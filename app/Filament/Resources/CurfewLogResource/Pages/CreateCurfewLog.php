<?php

namespace App\Filament\Resources\CurfewLogResource\Pages;

use App\Filament\Resources\CurfewLogResource;
use Filament\Resources\Pages\CreateRecord;
use Filament\Facades\Filament;

class CreateCurfewLog extends CreateRecord
{
    protected static string $resource = CurfewLogResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['recorded_by'] = Filament::auth()->id();

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
