<?php

namespace App\Filament\Resources\CourierServiceResource\RelationManagers;

use App\Filament\Resources\OrderResource\OrderResource;
use App\Models\Order;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'orders';

    protected static ?string $title = 'Assigned & Completed Orders';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('order_number')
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
                    ->searchable(['customer_name', 'shipping_city', 'customer_phone']),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Payment')
                    ->formatStateUsing(fn (?string $state, Order $record) => $record->isCod()
                        ? 'COD (' . ($record->payment_status === 'Paid' ? 'Paid' : 'Pending') . ')'
                        : 'Online')
                    ->badge()
                    ->color(fn (?string $state, Order $record) => $record->isCod()
                        ? ($record->payment_status === 'Paid' ? 'success' : 'warning')
                        : 'info'),

                Tables\Columns\TextColumn::make('status')
                    ->label('Order Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'Delivered' => 'success',
                        'Shipping' => 'primary',
                        'Packaging' => 'info',
                        'Cancelled' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('tracking_number')
                    ->label('Tracking #')
                    ->placeholder('—')
                    ->copyable(),

                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => 'Rs. ' . number_format((float) $state, 2))
                    ->weight('bold')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Placed At')
                    ->dateTime('M d, Y h:i A', timezone: config('app.timezone', 'Asia/Colombo'))
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\Filter::make('period')
                    ->form([
                        \Filament\Forms\Components\Select::make('range')
                            ->label('Time Period')
                            ->options([
                                'all_time' => 'All Time',
                                'daily' => 'Daily (Today)',
                                'weekly' => 'Weekly (7 Days)',
                                'monthly' => 'Monthly (This Month)',
                                'annually' => 'Annually (This Year)',
                                'custom' => 'Custom Date Range',
                            ])
                            ->default('all_time')
                            ->native(false)
                            ->live(),
                        \Filament\Forms\Components\DatePicker::make('from')
                            ->label('From Date')
                            ->visible(fn (\Filament\Forms\Get $get) => $get('range') === 'custom'),
                        \Filament\Forms\Components\DatePicker::make('to')
                            ->label('To Date')
                            ->visible(fn (\Filament\Forms\Get $get) => $get('range') === 'custom'),
                    ])
                    ->columns(3)
                    ->columnSpan(2)
                    ->query(fn (Builder $query, array $data): Builder => \App\Filament\Resources\CourierServiceResource\CourierServiceResource::applyOrderPeriodScope($query, $data)),
                Tables\Filters\SelectFilter::make('completion')
                    ->label('Order Progress')
                    ->options([
                        'completed' => 'Completed (Delivered)',
                        'active' => 'Active / Assigned (Not Delivered)',
                        'cancelled' => 'Cancelled',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'completed' => $query->where('status', 'Delivered'),
                            'active' => $query->whereIn('status', ['Processing', 'Packaging', 'Shipping']),
                            'cancelled' => $query->where('status', 'Cancelled'),
                            default => $query,
                        };
                    }),
            ], layout: Tables\Enums\FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->actions([
                Tables\Actions\Action::make('viewOrder')
                    ->label('View Order')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
