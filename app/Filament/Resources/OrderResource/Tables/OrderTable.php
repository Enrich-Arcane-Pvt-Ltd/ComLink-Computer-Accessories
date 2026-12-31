<?php

namespace App\Filament\Resources\OrderResource\Tables;

use App\Models\CourierService;
use App\Models\Order;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

class OrderTable
{
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // 1st column: Product Image (left) + Order Number & units/products count (right)
                Tables\Columns\ViewColumn::make('order_info')
                    ->label('Order Details')
                    ->view('filament.tables.columns.order-info')
                    ->searchable(query: fn ($query, $search) => $query->where('order_number', 'like', "%{$search}%")),

                // 2nd column: User Name + Guest/Registered indicator
                Tables\Columns\TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(['customer_name', 'customer_email'])
                    ->sortable()
                    ->weight('medium')
                    ->description(fn (Order $record) => ($record->is_guest || ! $record->user_id ? 'Guest • ' : 'Registered • ') . ($record->customer_email ?? '')),

                // 3rd column: Total Amount
                Tables\Columns\TextColumn::make('total_amount')
                    ->label('Total Amount')
                    ->formatStateUsing(fn ($state) => 'Rs. '.number_format((float) $state, 2))
                    ->description(fn ($record) => (float) ($record->refunded_amount ?? 0) > 0
                        ? 'Refunded: -Rs. '.number_format((float) $record->refunded_amount, 2).' ('.ucfirst($record->refund_status).')'
                        : null)
                    ->sortable()
                    ->weight('bold')
                    ->color('info'),

                // 4th column: Order Status (inline dropdown with confirmation modal)
                Tables\Columns\ViewColumn::make('status')
                    ->label('Order Status')
                    ->view('filament.tables.columns.order-status-select')
                    ->disabledClick()
                    ->sortable(),

                Tables\Columns\TextColumn::make('courier_name')
                    ->label('Courier')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: false),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Placed At')
                    ->dateTime('M d, Y h:i A', timezone: config('app.timezone', 'Asia/Colombo'))
                    ->description(fn (Order $record) => in_array($record->status, ['Processing', 'Packaging']) && $record->created_at?->lte(now()->subHours(24))
                        ? '⏰ Delayed dispatch (>24h)'
                        : null)
                    ->color(fn (Order $record) => in_array($record->status, ['Processing', 'Packaging']) && $record->created_at?->lte(now()->subHours(24))
                        ? 'warning'
                        : null)
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: false),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\Filter::make('delayed_dispatch')
                    ->label('Delayed Dispatch (>24h)')
                    ->query(fn (Builder $query): Builder => $query
                        ->whereIn('status', ['Processing', 'Packaging'])
                        ->where('created_at', '<=', now()->subHours(24))),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'Processing' => 'Processing',
                        'Packaging' => 'Packaging',
                        'Shipping' => 'Shipping',
                        'Delivered' => 'Delivered',
                        'Cancelled' => 'Cancelled',
                    ]),
                Tables\Filters\SelectFilter::make('payment_type')
                    ->label('Payment Method')
                    ->options([
                        'online' => 'Online Payment',
                        'cod' => 'Cash on Delivery',
                    ])
                    ->query(function (Builder $query, array $data) {
                        if (($data['value'] ?? null) === 'cod') {
                            return $query->where(function (Builder $q) {
                                $q->where('payment_method', 'like', '%Cash on Delivery%')
                                    ->orWhere('payment_method', 'COD');
                            });
                        }
                        if (($data['value'] ?? null) === 'online') {
                            return $query->where('payment_method', 'not like', '%Cash on Delivery%')
                                ->where('payment_method', '!=', 'COD');
                        }

                        return $query;
                    }),
                Tables\Filters\TernaryFilter::make('is_guest')
                    ->label('Customer Type')
                    ->placeholder('All Customers')
                    ->trueLabel('Guest Checkout Orders')
                    ->falseLabel('Registered Customers'),
            ])
            ->actions([
                Tables\Actions\Action::make('updateStatus')
                    ->label('Update Status')
                    ->extraAttributes(['style' => 'display:none'])
                    ->modalHeading(fn (Order $record): string => "Confirm Status Change (#{$record->order_number})")
                    ->modalDescription(function (Order $record, $livewire): string {
                        $next = $livewire->pendingStatus ?: $record->status;
                        return "Are you sure you want to change order status from \"{$record->status}\" to \"{$next}\"? The customer will be notified via email.";
                    })
                    ->modalSubmitActionLabel('Confirm')
                    ->modalCancelActionLabel('Cancel')
                    ->fillForm(fn (Order $record, $livewire): array => [
                        'status' => $livewire->pendingStatus ?: ($record->status ?? 'Processing'),
                        'courier_service_id' => $record->courier_service_id,
                        'tracking_number' => $record->tracking_number,
                    ])
                    ->form([
                        Forms\Components\Select::make('status')
                            ->label('New Order Status')
                            ->options([
                                'Processing' => 'Processing',
                                'Packaging' => 'Packaging',
                                'Shipping' => 'Shipping',
                                'Delivered' => 'Delivered',
                                'Cancelled' => 'Cancelled',
                            ])
                            ->required()
                            ->native(false)
                            ->live(),
                        Forms\Components\Select::make('courier_service_id')
                            ->label('Courier Service (Required for Shipping)')
                            ->placeholder('Please assign a courier service')
                            ->options(fn () => CourierService::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->native(false)
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'Shipping')
                            ->required(fn (Forms\Get $get): bool => $get('status') === 'Shipping'),
                        Forms\Components\TextInput::make('tracking_number')
                            ->label('Tracking Number (Optional)')
                            ->maxLength(100)
                            ->visible(fn (Forms\Get $get): bool => $get('status') === 'Shipping'),
                    ])
                    ->action(function (Order $record, array $data, $livewire): void {
                        $updates = ['status' => $data['status']];

                        if ($data['status'] === 'Shipping' && ! empty($data['courier_service_id'])) {
                            $courier = CourierService::find($data['courier_service_id']);
                            $updates['courier_service_id'] = $courier?->id;
                            $updates['courier_name'] = $courier?->name ?? $record->courier_name;
                            if (! empty($data['tracking_number'])) {
                                $updates['tracking_number'] = $data['tracking_number'];
                            }
                        }

                        $record->update($updates);
                        $livewire->pendingStatus = null;

                        Notification::make()
                            ->title("Order #{$record->order_number} updated to {$data['status']}")
                            ->body(! empty($record->customer_email) ? 'Customer notification email has been queued/sent.' : null)
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('shipOrder')
                    ->label('Ship')
                    ->icon('heroicon-o-truck')
                    ->color('primary')
                    ->visible(fn (Order $record) => in_array($record->status, ['Processing', 'Packaging'], true))
                    ->fillForm(fn (Order $record): array => [
                        'courier_service_id' => $record->courier_service_id,
                        'tracking_number' => $record->tracking_number,
                    ])
                    ->form([
                        Forms\Components\Select::make('courier_service_id')
                            ->label('Select Courier Service')
                            ->placeholder('Please assign a courier service')
                            ->options(fn () => CourierService::where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->required()
                            ->searchable()
                            ->native(false),
                        Forms\Components\TextInput::make('tracking_number')
                            ->label('Tracking Number (Optional)')
                            ->maxLength(100),
                    ])
                    ->action(function (Order $record, array $data): void {
                        $courier = CourierService::find($data['courier_service_id']);
                        $record->update([
                            'status' => 'Shipping',
                            'courier_service_id' => $courier?->id,
                            'courier_name' => $courier?->name ?? $record->courier_name,
                            'tracking_number' => $data['tracking_number'] ?: $record->tracking_number,
                        ]);

                        Notification::make()
                            ->title("Order #{$record->order_number} marked as Shipping via {$courier?->name}")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('confirmCod')
                    ->label('Confirm COD')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->visible(fn (Order $record) => $record->isCod() && $record->payment_status !== 'Paid' && $record->status !== 'Cancelled')
                    ->requiresConfirmation()
                    ->action(function (Order $record): void {
                        $record->confirmCodPayment();
                        Cache::forget('nav_badge_cod_pending');

                        Notification::make()
                            ->title("COD Payment Confirmed (#{$record->order_number})")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\Action::make('refund')
                    ->label('Refund')
                    ->icon('heroicon-o-receipt-refund')
                    ->color('warning')
                    ->visible(fn ($record) => $record->isPaidOrDeliveredCod() && $record->refund_status !== 'full')
                    ->url(fn ($record) => \App\Filament\Resources\CustomerReturnResource\CustomerReturnResource::getUrl('create') . '?order_id=' . $record->id),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
