<?php

namespace App\Filament\Resources\RoomInventoryResource\Pages;

use App\Filament\Resources\RoomInventoryResource;
use App\Models\Reservation;
use Filament\Resources\Pages\CreateRecord;
use Filament\Facades\Filament;

class CreateRoomInventory extends CreateRecord
{
    protected static string $resource = RoomInventoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['inspected_by'] = Filament::auth()->id();

        // If reservation is found for this student and room, auto-link it
        if (!empty($data['student_id']) && !empty($data['room_id'])) {
            $reservation = Reservation::where('user_id', $data['student_id'])
                ->where('room_id', $data['room_id'])
                ->first();
            if ($reservation) {
                $data['reservation_id'] = $reservation->id;
            }
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
