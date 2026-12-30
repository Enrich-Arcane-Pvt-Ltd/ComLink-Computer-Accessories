<?php

namespace App\Filament\Resources\ShippingFeeResource;

use App\Filament\Resources\ShippingFeeResource\Pages;
use App\Models\ShippingFee;
use App\Support\SriLankaLocations;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class ShippingFeeResource extends Resource
{
    protected static ?string $model = ShippingFee::class;

    protected static ?string $navigationGroup = 'Financial Settings';

    protected static ?string $navigationLabel = 'Shipping Fees';

    protected static ?string $slug = 'financial-settings/shipping-fees';

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        $provinces = array_keys(SriLankaLocations::provincesWithCities());
        $provinceOptions = array_combine($provinces, $provinces);

        return $form->schema([
            Forms\Components\Section::make('City Shipping Fee Configuration')
                ->schema([
                    Forms\Components\Select::make('province')
                        ->label('State / Province')
                        ->options($provinceOptions)
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('city', null)),

                    Forms\Components\Select::make('city')
                        ->label('City / Town')
                        ->options(function (Get $get) {
                            $province = $get('province');
                            $map = SriLankaLocations::provincesWithCities();
                            if ($province && isset($map[$province])) {
                                $list = $map[$province];
                                sort($list);

                                return array_combine($list, $list);
                            }

                            return SriLankaLocations::allCityOptions();
                        })
                        ->searchable()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Get $get, Set $set) {
                            if ($state && ! $get('province')) {
                                $detected = SriLankaLocations::provinceForCity($state);
                                if ($detected) {
                                    $set('province', $detected);
                                }
                            }
                        }),

                    Forms\Components\Toggle::make('is_free')
                        ->label('Free Shipping for this City')
                        ->live()
                        ->afterStateUpdated(function (bool $state, Set $set) {
                            if ($state) {
                                $set('fee', 0);
                            }
                        }),

                    Forms\Components\TextInput::make('fee')
                        ->label('Shipping Fee (Rs.)')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('Rs.')
                        ->default(0)
                        ->disabled(fn (Get $get) => (bool) $get('is_free'))
                        ->dehydrated()
                        ->required(),

                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        $provinces = array_keys(SriLankaLocations::provincesWithCities());
        $provinceOptions = array_combine($provinces, $provinces);

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('city')
                    ->label('City / Town')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('province')
                    ->label('Province')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('fee')
                    ->label('Shipping Fee')
                    ->formatStateUsing(fn ($state, ShippingFee $record) => $record->is_free || (float) $state <= 0
                        ? 'FREE'
                        : 'Rs. ' . number_format((float) $state, 2))
                    ->badge()
                    ->color(fn ($state, ShippingFee $record) => $record->is_free || (float) $state <= 0 ? 'success' : 'info')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->defaultSort('city')
            ->filters([
                Tables\Filters\SelectFilter::make('province')
                    ->options($provinceOptions),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShippingFees::route('/'),
        ];
    }
}
