<?php

namespace App\Filament\Resources\CodSettlementResource;

use App\Filament\Resources\CodSettlementResource\Pages;
use App\Models\CourierService;
use App\Models\Order;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CodSettlementResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationGroup = 'Financial Settings';

    protected static ?string $navigationLabel = 'COD Settlements';

    protected static ?string $modelLabel = 'COD Order';

    protected static ?string $pluralModelLabel = 'COD Settlements';

    protected static ?string $slug = 'financial-settings/cod-settlements';

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        return Cache::remember('nav_badge_cod_pending', 60, function () {
            $count = static::getEloquentQuery()
                ->where('payment_status', '!=', 'Paid')
                ->where('status', '!=', 'Cancelled')
                ->count();

            return $count > 0 ? (string) $count : null;
        });
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where(function (Builder $q) {
                $q->where('payment_method', 'like', '%Cash on Delivery%')
                    ->orWhere('payment_method', 'COD');
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('Order #')
                    ->searchable()
                    ->sortable()
                    ->weight('bold')
                    ->fontFamily('mono')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->description(fn (Order $record) => $record->shipping_city . ' • ' . $record->customer_phone)
                    ->searchable(['customer_name', 'customer_phone', 'shipping_city']),

                Tables\Columns\TextColumn::make('courier_name')
                    ->label('Courier Service')
                    ->badge()
                    ->color('info')
                    ->placeholder('Not Assigned')
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Delivery Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Delivered' => 'success',
                        'Shipping' => 'primary',
                        'Packaging' => 'info',
                        'Cancelled' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('COD Amount')
                    ->formatStateUsing(fn ($state) => 'Rs. ' . number_format((float) $state, 2))
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('cod_status')
                    ->label('Settlement')
                    ->formatStateUsing(fn (?string $state, Order $record) => $record->payment_status === 'Paid'
                        ? 'Confirmed (Paid)'
                        : ($record->status === 'Cancelled' ? 'Cancelled' : 'Pending Collection'))
                    ->badge()
                    ->color(fn (?string $state, Order $record) => $record->payment_status === 'Paid'
                        ? 'success'
                        : ($record->status === 'Cancelled' ? 'danger' : 'warning')),

                Tables\Columns\TextColumn::make('cod_confirmed_at')
                    ->label('Confirmed At')
                    ->dateTime('M d, Y h:i A', timezone: config('app.timezone', 'Asia/Colombo'))
                    ->placeholder('—')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('courier_service_id')
                    ->label('Courier Service')
                    ->options(fn () => CourierService::orderBy('name')->pluck('name', 'id')->all()),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Settlement Status')
                    ->options([
                        'Pending' => 'Pending Collection',
                        'Paid' => 'Confirmed (Paid)',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('confirmCod')
                    ->label('Confirm Received')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->payment_status !== 'Paid' && $record->status !== 'Cancelled')
                    ->requiresConfirmation()
                    ->modalHeading(fn (Order $record) => "Confirm COD Payment — #{$record->order_number}")
                    ->modalDescription(fn (Order $record) => 'Confirm that Rs. ' . number_format((float) $record->total_amount, 2) . ' has been received from ' . ($record->courier_name ?: 'courier') . '? This will add the amount to Sales Info and Profit & Loss Analysis.')
                    ->action(function (Order $record): void {
                        $record->confirmCodPayment();
                        Cache::forget('nav_badge_cod_pending');

                        Notification::make()
                            ->title("COD Payment Confirmed (#{$record->order_number})")
                            ->success()
                            ->send();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('confirmCodBulk')
                    ->label('Confirm COD Payment Received')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records): void {
                        $confirmed = 0;
                        foreach ($records as $order) {
                            if ($order instanceof Order && $order->payment_status !== 'Paid' && $order->status !== 'Cancelled') {
                                $order->confirmCodPayment();
                                $confirmed++;
                            }
                        }
                        Cache::forget('nav_badge_cod_pending');

                        Notification::make()
                            ->title("Confirmed {$confirmed} COD payment(s)")
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCodSettlements::route('/'),
        ];
    }
}
