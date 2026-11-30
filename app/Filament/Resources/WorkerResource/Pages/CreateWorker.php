<?php

namespace App\Filament\Resources\WorkerResource\Pages;

use App\Filament\Resources\WorkerResource;
use App\Models\User;
use App\Models\Worker;
use App\Notifications\WorkerCredentialsNotification;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class CreateWorker extends CreateRecord
{
    protected static string $resource = WorkerResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        // 1. Create the user account with role: worker
        $temporaryPassword = $data['temporary_password'] ?? 'Wrk123@Pass!';

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone_number' => $data['phone_number'] ?? null,
            'gender' => $data['gender'] ?? 'male',
            'role' => 'worker',
            'password' => Hash::make($temporaryPassword),
            'must_change_password' => true,
        ]);

        // 2. Create Worker profile
        $worker = Worker::create([
            'user_id' => $user->id,
            'staff_id' => $data['staff_id'],
            'department' => $data['department'],
            'job_title' => $data['job_title'],
            'assigned_block' => $data['assigned_block'] ?? null,
            'status' => $data['status'] ?? 'active',
            'hire_date' => $data['hire_date'] ?? now(),
            'notes' => $data['notes'] ?? null,
        ]);

        // 3. Send email with login credentials
        try {
            $user->notify(new WorkerCredentialsNotification(
                name: $user->name,
                email: $user->email,
                password: $temporaryPassword,
                staffId: $worker->staff_id,
                jobTitle: $worker->job_title
            ));

            Notification::make()
                ->title('Staff Member Created & Emailed')
                ->body("Login credentials and temporary password were sent to {$user->email}.")
                ->success()
                ->send();
        } catch (\Exception $e) {
            Notification::make()
                ->title('Staff Created (Email Queued/Logged)')
                ->body("Worker was created with password: {$temporaryPassword}. Note: " . $e->getMessage())
                ->warning()
                ->send();
        }

        return $worker;
    }
}
