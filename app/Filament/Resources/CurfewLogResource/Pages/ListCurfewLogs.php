<?php

namespace App\Filament\Resources\CurfewLogResource\Pages;

use App\Filament\Resources\CurfewLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCurfewLogs extends ListRecords
{
    protected static string $resource = CurfewLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()->label('Record Curfew Infraction'),
        ];
    }
}
