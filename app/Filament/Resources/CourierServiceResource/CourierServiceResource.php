<?php

namespace App\Filament\Resources\CourierServiceResource;

use App\Filament\Resources\CourierServiceResource\Pages;
use App\Filament\Resources\CourierServiceResource\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\CourierServiceResource\Widgets\CourierStatsOverview;
use App\Models\CourierService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

class CourierServiceResource extends Resource
{
    protected static ?string $model = CourierService::class;

    protected static ?string $navigationGroup = 'Financial Settings';

    protected static ?string $navigationLabel = 'Courier Services';

    protected static ?string $slug = 'financial-settings/courier-services';

    protected static ?string $navigationIcon = 'heroicon-o-truck';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Courier Service Details')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Courier Name')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    Forms\Components\TextInput::make('phone')
                        ->label('Contact Phone')
                        ->tel()
                        ->maxLength(50),
                    Forms\Components\TextInput::make('tracking_url')
                        ->label('Tracking URL (Optional)')
                        ->url()
                        ->placeholder('https://courier.example.com/track/')
                        ->maxLength(255),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true),
                    Forms\Components\Textarea::make('notes')
                        ->label('Notes')
                        ->rows(2)
                        ->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Courier Summary')
                ->schema([
                    Infolists\Components\TextEntry::make('name')
                        ->label('Courier Name')
                        ->weight('bold'),
                    Infolists\Components\TextEntry::make('phone')
                        ->label('Contact Phone')
                        ->placeholder('—'),
                    Infolists\Components\TextEntry::make('tracking_url')
                        ->label('Tracking URL')
                        ->placeholder('—'),
                    Infolists\Components\IconEntry::make('is_active')
                        ->label('Active')
                        ->boolean(),
                    Infolists\Components\TextEntry::make('assigned_count')
                        ->label('Total Assigned Orders')
                        ->state(fn (CourierService $record) => $record->orders()->count())
                        ->badge()
                        ->color('info'),
                    Infolists\Components\TextEntry::make('completed_count')
                        ->label('Completed (Delivered)')
                        ->state(fn (CourierService $record) => $record->orders()->where('status', 'Delivered')->count())
                        ->badge()
                        ->color('success'),
                    Infolists\Components\TextEntry::make('active_count')
                        ->label('In Progress (Processing / Packaging / Shipping)')
                        ->state(fn (CourierService $record) => $record->orders()->whereIn('status', ['Processing', 'Packaging', 'Shipping'])->count())
                        ->badge()
                        ->color('warning'),
                    Infolists\Components\TextEntry::make('notes')
                        ->label('Notes')
                        ->placeholder('—')
                        ->columnSpanFull(),
                ])->columns(4),
        ]);
    }

    public static function applyOrderPeriodScope(Builder $query, array $data): Builder
    {
        $range = $data['range'] ?? 'all_time';
        $tz = config('app.timezone', 'Asia/Colombo');

        return match ($range) {
            'daily' => $query->whereBetween('created_at', [
                Carbon::today($tz)->startOfDay(),
                Carbon::today($tz)->endOfDay(),
            ]),
            'weekly' => $query->where('created_at', '>=', Carbon::now($tz)->subDays(6)->startOfDay()),
            'monthly' => $query->whereBetween('created_at', [
                Carbon::now($tz)->startOfMonth(),
                Carbon::now($tz)->endOfMonth(),
            ]),
            'annually' => $query->whereBetween('created_at', [
                Carbon::now($tz)->startOfYear(),
                Carbon::now($tz)->endOfYear(),
            ]),
            'custom' => $query
                ->when(! empty($data['from']), fn (Builder $q) => $q->where('created_at', '>=', Carbon::parse($data['from'], $tz)->startOfDay()))
                ->when(! empty($data['to']), fn (Builder $q) => $q->where('created_at', '<=', Carbon::parse($data['to'], $tz)->endOfDay())),
            default => $query,
        };
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (Builder $query) use ($table): Builder {
                $periodData = $table->getLivewire()?->tableFilters['period'] ?? ['range' => 'all_time'];

                return $query->withCount([
                    'orders' => fn (Builder $q) => static::applyOrderPeriodScope($q, $periodData),
                    'orders as completed_orders_count' => fn (Builder $q) => static::applyOrderPeriodScope($q->where('status', 'Delivered'), $periodData),
                    'orders as in_progress_orders_count' => fn (Builder $q) => static::applyOrderPeriodScope($q->whereIn('status', ['Processing', 'Packaging', 'Shipping']), $periodData),
                ])->withSum([
                    'orders as total_orders_amount' => fn (Builder $q) => static::applyOrderPeriodScope($q->where('status', '!=', 'Cancelled'), $periodData),
                ], 'total_amount');
            })
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Courier Service')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Contact')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('orders_count')
                    ->label('Assigned / Completed Orders')
                    ->state(fn (CourierService $record): int => (int) ($record->orders_count ?? 0))
                    ->formatStateUsing(fn ($state) => (int) $state . ' Assigned')
                    ->description(fn (CourierService $record) => ((int) ($record->completed_orders_count ?? 0)) . ' Completed (Delivered)'
                        . ' • ' . ((int) ($record->in_progress_orders_count ?? 0)) . ' In Progress')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('total_orders_amount')
                    ->label('Order Value')
                    ->state(fn (CourierService $record): float => (float) ($record->total_orders_amount ?? 0))
                    ->formatStateUsing(fn ($state) => 'Rs. ' . number_format((float) $state, 2))
                    ->weight('semibold')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->filters([
                Tables\Filters\Filter::make('period')
                    ->form([
                        Forms\Components\Select::make('range')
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
                        Forms\Components\DatePicker::make('from')
                            ->label('From Date')
                            ->visible(fn (Forms\Get $get) => $get('range') === 'custom'),
                        Forms\Components\DatePicker::make('to')
                            ->label('To Date')
                            ->visible(fn (Forms\Get $get) => $get('range') === 'custom'),
                    ])
                    ->columns(3)
                    ->columnSpan(2)
                    ->query(fn (Builder $query): Builder => $query),
                Tables\Filters\SelectFilter::make('id')
                    ->label('Courier Service')
                    ->options(fn () => CourierService::orderBy('name')->pluck('name', 'id')->toArray())
                    ->placeholder('All Courier Services')
                    ->searchable(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getWidgets(): array
    {
        return [
            CourierStatsOverview::class,
        ];
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourierServices::route('/'),
            'view' => Pages\ViewCourierService::route('/{record}'),
        ];
    }
}
