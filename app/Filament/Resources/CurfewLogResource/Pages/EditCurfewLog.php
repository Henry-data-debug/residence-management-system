<?php

namespace App\Filament\Resources\CurfewLogResource\Pages;

use App\Filament\Resources\CurfewLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditCurfewLog extends EditRecord
{
    protected static string $resource = CurfewLogResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
