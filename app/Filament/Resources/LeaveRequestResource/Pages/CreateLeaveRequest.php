<?php

namespace App\Filament\Resources\LeaveRequestResource\Pages;

use App\Filament\Resources\LeaveRequestResource;
use App\Models\Worker;
use Filament\Resources\Pages\CreateRecord;
use Filament\Facades\Filament;

class CreateLeaveRequest extends CreateRecord
{
    protected static string $resource = LeaveRequestResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $worker = Worker::find($data['worker_id']);
        if ($worker) {
            $data['user_id'] = $worker->user_id;
        } else {
            $data['user_id'] = Filament::auth()->id();
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
