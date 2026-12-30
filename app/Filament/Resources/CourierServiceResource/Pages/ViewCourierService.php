<?php

namespace App\Filament\Resources\CourierServiceResource\Pages;

use App\Filament\Resources\CourierServiceResource\CourierServiceResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewCourierService extends ViewRecord
{
    protected static string $resource = CourierServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }
}
