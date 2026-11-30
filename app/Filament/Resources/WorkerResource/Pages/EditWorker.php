<?php

namespace App\Filament\Resources\WorkerResource\Pages;

use App\Filament\Resources\WorkerResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWorker extends EditRecord
{
    protected static string $resource = WorkerResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['name'] = $this->record->user->name ?? '';
        $data['email'] = $this->record->user->email ?? '';
        $data['phone_number'] = $this->record->user->phone_number ?? '';
        $data['gender'] = $this->record->user->gender ?? 'male';

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['name']) || isset($data['email']) || isset($data['phone_number'])) {
            $this->record->user->update([
                'name' => $data['name'] ?? $this->record->user->name,
                'email' => $data['email'] ?? $this->record->user->email,
                'phone_number' => $data['phone_number'] ?? $this->record->user->phone_number,
                'gender' => $data['gender'] ?? $this->record->user->gender,
            ]);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
