<?php

namespace App\Filament\Resources\RoomInventoryResource\Pages;

use App\Filament\Resources\RoomInventoryResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRoomInventory extends EditRecord
{
    protected static string $resource = RoomInventoryResource::class;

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
