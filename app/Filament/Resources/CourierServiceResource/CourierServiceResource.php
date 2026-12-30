<?php

namespace App\Filament\Resources\CourierServiceResource;

use App\Filament\Resources\CourierServiceResource\Pages;
use App\Filament\Resources\CourierServiceResource\RelationManagers\OrdersRelationManager;
use App\Models\CourierService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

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
                ])->columns(4),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount([
                'orders',
                'orders as completed_orders_count' => fn (Builder $q) => $q->where('status', 'Delivered'),
            ]))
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
                    ->formatStateUsing(fn ($state) => "{$state} Assigned")
                    ->description(fn (CourierService $record) => ((int) ($record->completed_orders_count ?? 0)) . ' Completed (Delivered)')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Active'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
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
