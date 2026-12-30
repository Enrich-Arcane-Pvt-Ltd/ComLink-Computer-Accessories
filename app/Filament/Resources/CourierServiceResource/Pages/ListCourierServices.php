<?php

namespace App\Filament\Resources\CourierServiceResource\Pages;

use App\Filament\Resources\CourierServiceResource\CourierServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCourierServices extends ListRecords
{
    protected static string $resource = CourierServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Add Courier Service'),
        ];
    }
}
