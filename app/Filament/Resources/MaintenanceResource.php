<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MaintenanceResource\Pages;
use App\Models\Maintenance;
use App\Models\User;
use App\Notifications\MaintenanceNotification;
use Filament\Forms;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

class MaintenanceResource extends Resource
{
    protected static ?string $model = Maintenance::class;

    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected static ?string $navigationLabel = 'Maintenance & Work Orders';

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['reservation.user', 'reservation.room.apartment', 'technician']);
        $user = Filament::auth()->user();

        if ($user && $user->role === 'worker') {
            // Worker sees tickets assigned to them or unassigned
            $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)
                  ->orWhereNull('assigned_to');
            });
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('reservation_id')
                    ->label('Room / Student Reservation')
                    ->options(function () {
                        return \App\Models\Reservation::with(['user', 'room.apartment'])
                            ->get()
                            ->mapWithKeys(function ($reservation) {
                                $apt = $reservation->room?->apartment?->number ?? 'N/A';
                                $rm = $reservation->room?->room_number ?? 'N/A';
                                return [
                                    $reservation->id => "{$reservation->user->name} — Apt {$apt}, Rm {$rm}"
                                ];
                            });
                    })
                    ->searchable()                    
                    ->required(),

                Forms\Components\Select::make('type')
                    ->label('Category')
                    ->options([
                        'AC' => 'AC / Air Conditioning',
                        'Heater' => 'Heater',
                        'Water Leakage' => 'Plumbing & Water Leakage',
                        'Lights' => 'Electrical & Lighting',
                        'Bathroom' => 'Bathroom Fixtures',
                        'Carpentry' => 'Carpentry & Doors/Windows',
                        'Cleaning' => 'Deep Cleaning Request',
                        'Other' => 'Other / General Repair',
                    ])
                    ->required(),

                Forms\Components\Select::make('assigned_to')
                    ->label('Assigned Technician / Worker')
                    ->options(function () {
                        return User::whereIn('role', ['worker', 'fmd'])
                            ->with(['worker.leaveRequests'])
                            ->get()
                            ->mapWithKeys(function ($w) {
                                $title = $w->worker?->job_title ?? $w->role;
                                $dept = $w->worker?->department ? " [{$w->worker->department}]" : '';
                                $isOnLeave = $w->worker?->isOnLeave();
                                $statusSuffix = $isOnLeave ? ' ⚠️ (ON LEAVE)' : ' ✅ (Available)';
                                return [$w->id => "{$w->name} - {$title}{$dept}{$statusSuffix}"];
                            });
                    })
                    ->searchable()
                    ->helperText('Workers marked ⚠️ (ON LEAVE) currently have active approved leave.')
                    ->nullable(),

                Forms\Components\Select::make('priority')
                    ->label('Urgency & Priority')
                    ->options([
                        'low' => 'Low Priority',
                        'medium' => 'Medium Priority',
                        'high' => 'High Priority',
                        'urgent' => '🚨 Urgent / Emergency',
                    ])
                    ->default('medium')
                    ->required(),

                Forms\Components\DateTimePicker::make('scheduled_date')
                    ->label('Scheduled Work Date & Time')
                    ->placeholder('When should worker start?')
                    ->nullable(),

                Forms\Components\DateTimePicker::make('due_date')
                    ->label('Deadline / Expected Completion')
                    ->placeholder('When must work be completed?')
                    ->nullable(),

                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending Assignment',
                        'in_progress' => 'In Progress / Assigned',
                        'completed' => 'Resolved / Completed',
                        'cancelled' => 'Cancelled',
                    ])
                    ->default('pending')
                    ->required(),

                Forms\Components\Textarea::make('description')
                    ->label('Reported Issue Description')
                    ->required()
                    ->columnSpanFull(),

                Forms\Components\Textarea::make('resolution_notes')
                    ->label('Technician Resolution / Action Taken')
                    ->columnSpanFull()
                    ->placeholder('Describe what was repaired or replaced...'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Search student name, phone, worker, issue...')
            ->columns([
                Tables\Columns\TextColumn::make('reservation.user.name')
                    ->label('Student / Room')
                    ->description(function (Maintenance $record) {
                        $apt = $record->reservation?->room?->apartment?->number ?? 'N/A';
                        $rm = $record->reservation?->room?->room_number ?? 'N/A';
                        $phone = $record->reservation?->user?->phone_number ? ' • ' . $record->reservation->user->phone_number : '';
                        return "Apt {$apt}, Rm {$rm}{$phone}";
                    })
                    ->sortable()
                    ->searchable(['name', 'phone_number']),

                Tables\Columns\TextColumn::make('type')
                    ->label('Issue')
                    ->badge()
                    ->searchable(),

                Tables\Columns\TextColumn::make('description')
                    ->label('Description')
                    ->limit(40)
                    ->tooltip(fn (Maintenance $record) => $record->description),

                Tables\Columns\BadgeColumn::make('priority')
                    ->label('Priority')
                    ->colors([
                        'danger' => 'urgent',
                        'warning' => 'high',
                        'info' => 'medium',
                        'gray' => 'low',
                    ])
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'urgent' => '🚨 Urgent',
                        'high' => 'High',
                        'medium' => 'Medium',
                        'low' => 'Low',
                        default => ucfirst($state),
                    })
                    ->sortable(),

                Tables\Columns\TextColumn::make('scheduled_date')
                    ->label('Scheduled For')
                    ->dateTime('d M, H:i')
                    ->placeholder('Flexible')
                    ->sortable(),

                Tables\Columns\TextColumn::make('technician.name')
                    ->label('Assigned Worker')
                    ->placeholder('Unassigned')
                    ->badge()
                    ->color(fn (Maintenance $record) => $record->technician?->worker?->isOnLeave() ? 'warning' : 'info')
                    ->description(fn (Maintenance $record) => $record->technician?->worker?->isOnLeave() ? '⚠️ On Leave' : ($record->technician?->worker?->job_title ?? ''))
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'completed' => 'success',
                        'in_progress' => 'info',
                        'pending' => 'warning',
                        'cancelled' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Reported At')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Issue Category')
                    ->options([
                        'AC' => 'AC',
                        'Heater' => 'Heater',
                        'Water Leakage' => 'Water Leakage',
                        'Lights' => 'Lights',
                        'Bathroom' => 'Bathroom',
                    ]),
                SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending',
                        'in_progress' => 'In Progress',
                        'completed' => 'Completed',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('start_work')
                    ->label('Start Work')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->visible(fn (Maintenance $record) => $record->status === 'pending')
                    ->action(function (Maintenance $record) {
                        $record->update([
                            'status' => 'in_progress',
                            'assigned_to' => $record->assigned_to ?? Filament::auth()->id(),
                        ]);
                        Notification::make()
                            ->title('Work Order In Progress')
                            ->info()
                            ->send();
                    }),

                Tables\Actions\Action::make('resolve')
                    ->label('Mark Resolved')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->visible(fn (Maintenance $record) => in_array($record->status, ['pending', 'in_progress']))
                    ->form([
                        Forms\Components\Textarea::make('resolution_notes')
                            ->label('Action Taken / Resolution Summary')
                            ->required(),
                    ])
                    ->action(function (Maintenance $record, array $data) {
                        $record->update([
                            'status' => 'completed',
                            'resolution_notes' => $data['resolution_notes'],
                        ]);
                        Notification::make()
                            ->title('Maintenance Ticket Resolved')
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'worker', 'hr']);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMaintenances::route('/'),
        ];
    }
}
