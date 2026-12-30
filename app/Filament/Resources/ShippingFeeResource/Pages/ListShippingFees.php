<?php

namespace App\Filament\Resources\ShippingFeeResource\Pages;

use App\Filament\Resources\ShippingFeeResource\ShippingFeeResource;
use App\Models\SystemSetting;
use Filament\Actions;
use Filament\Forms;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListShippingFees extends ListRecords
{
    protected static string $resource = ShippingFeeResource::class;

    public function getSubheading(): ?string
    {
        $settings = SystemSetting::first();
        $mode = $settings?->shipping_fee_mode ?? 'free';
        $fixed = number_format((float) ($settings?->shipping_fixed_fee ?? 0), 2);

        $modeText = match ($mode) {
            'fixed' => "Fixed Fee for All Cities (Rs. {$fixed})",
            'city_wise' => "City-Wise Custom Fees (Fallback: Rs. {$fixed})",
            default => 'Free Shipping (All Cities)',
        };

        return "Active Mode: {$modeText}";
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('globalShippingSettings')
                ->label('Global Shipping Settings')
                ->icon('heroicon-o-cog-6-tooth')
                ->color('gray')
                ->fillForm(function (): array {
                    $settings = SystemSetting::first();

                    return [
                        'shipping_fee_mode' => $settings?->shipping_fee_mode ?? 'free',
                        'shipping_fixed_fee' => (float) ($settings?->shipping_fixed_fee ?? 0),
                    ];
                })
                ->form([
                    Forms\Components\Select::make('shipping_fee_mode')
                        ->label('Shipping Fee Mode')
                        ->options([
                            'free' => 'Free Shipping (All Cities)',
                            'fixed' => 'Fixed Fee (Same Fee for All Cities)',
                            'city_wise' => 'City-Wise Custom Fees (Table Below + Fallback)',
                        ])
                        ->required()
                        ->live()
                        ->native(false),
                    Forms\Components\TextInput::make('shipping_fixed_fee')
                        ->label('Fixed / Fallback Shipping Fee (Rs.)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('Rs.')
                        ->default(0)
                        ->visible(fn (Get $get) => in_array($get('shipping_fee_mode'), ['fixed', 'city_wise'], true))
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $settings = SystemSetting::firstOrCreate([]);
                    $mode = $data['shipping_fee_mode'];

                    $settings->update([
                        'shipping_fee_mode' => $mode,
                        'shipping_fixed_fee' => $mode === 'free' ? 0 : ($data['shipping_fixed_fee'] ?? 0),
                    ]);

                    Notification::make()
                        ->title('Global shipping settings updated')
                        ->success()
                        ->send();
                }),

            Actions\CreateAction::make()
                ->label('Add City Shipping Fee'),
        ];
    }
}
