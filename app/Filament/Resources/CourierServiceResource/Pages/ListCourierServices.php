<?php

namespace App\Filament\Resources\CourierServiceResource\Pages;

use App\Filament\Resources\CourierServiceResource\CourierServiceResource;
use App\Filament\Resources\CourierServiceResource\Widgets\CourierStatsOverview;
use Filament\Actions;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;

class ListCourierServices extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = CourierServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add Courier Service'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            CourierStatsOverview::class,
        ];
    }
}
