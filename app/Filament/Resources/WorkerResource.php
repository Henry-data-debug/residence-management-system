<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkerResource\Pages;
use App\Models\User;
use App\Models\Worker;
use App\Notifications\WorkerCredentialsNotification;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Filament\Notifications\Notification;

class WorkerResource extends Resource
{
    protected static ?string $model = Worker::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';
    
    protected static ?string $navigationLabel = 'Staff & Workers';
    
    protected static ?string $modelLabel = 'Worker';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Personal & Account Credentials')
                    ->description('Create the staff account and set login credentials')
                    ->schema([
                        Forms\Components\TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->label('Full Name'),

                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->label('Work / Personal Email'),

                        Forms\Components\TextInput::make('phone_number')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->label('Phone Number (e.g. +254 7XX XXX XXX)'),

                        Forms\Components\Select::make('gender')
                            ->options([
                                'male' => 'Male',
                                'female' => 'Female',
                            ])
                            ->required(),

                        Forms\Components\TextInput::make('temporary_password')
                            ->default(fn () => 'Wrk' . rand(100, 999) . '@' . Str::random(3) . '!')
                            ->required()
                            ->label('Temporary Password')
                            ->helperText('This temporary password will be securely emailed to the worker.')
                            ->visibleOn('create'),
                    ])->columns(2),

                Forms\Components\Section::make('Employment & Hostel Assignment')
                    ->schema([
                        Forms\Components\TextInput::make('staff_id')
                            ->default(fn () => 'EMP-' . rand(1000, 9999))
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->label('Staff ID / Payroll #'),

                        Forms\Components\Select::make('department')
                            ->options([
                                'Maintenance' => 'Maintenance & Repairs',
                                'Housekeeping' => 'Housekeeping & Cleaning',
                                'Hostel Warden' => 'Hostel Warden / Matron',
                                'Security' => 'Security & Safety',
                                'Administration' => 'Administration / Support',
                            ])
                            ->required()
                            ->searchable(),

                        Forms\Components\TextInput::make('job_title')
                            ->required()
                            ->label('Position / Job Title')
                            ->placeholder('e.g. Electrician, Plumber, Floor Cleaner, Night Guard'),

                        Forms\Components\Select::make('assigned_block')
                            ->options([
                                'All Blocks' => 'All Hostel Blocks',
                                'Block A (Male)' => 'Block A (Male)',
                                'Block B (Female)' => 'Block B (Female)',
                                'Block C' => 'Block C',
                                'Administration Wing' => 'Administration Wing',
                            ])
                            ->required(),

                        Forms\Components\DatePicker::make('hire_date')
                            ->default(now())
                            ->required()
                            ->label('Date of Employment'),

                        Forms\Components\Select::make('status')
                            ->options([
                                'active' => 'Active',
                                'on_leave' => 'On Leave',
                                'inactive' => 'Inactive / Terminated',
                            ])
                            ->default('active')
                            ->required(),

                        Forms\Components\Textarea::make('notes')
                            ->columnSpanFull()
                            ->placeholder('Additional notes regarding shifts, emergency contact, or certifications'),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('staff_id')
                    ->label('Staff ID')
                    ->sortable()
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Employee Name')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('department')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Maintenance' => 'warning',
                        'Housekeeping' => 'info',
                        'Hostel Warden' => 'primary',
                        'Security' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('job_title')
                    ->label('Job Title')
                    ->searchable(),

                Tables\Columns\TextColumn::make('assigned_block')
                    ->label('Hostel Block')
                    ->searchable(),

                Tables\Columns\TextColumn::make('user.phone_number')
                    ->label('Phone Number')
                    ->searchable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'active' => 'success',
                        'on_leave' => 'warning',
                        'inactive' => 'danger',
                        default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('hire_date')
                    ->date()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('department')
                    ->options([
                        'Maintenance' => 'Maintenance',
                        'Housekeeping' => 'Housekeeping',
                        'Hostel Warden' => 'Hostel Warden',
                        'Security' => 'Security',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'active' => 'Active',
                        'on_leave' => 'On Leave',
                        'inactive' => 'Inactive',
                    ]),
            ])
            ->actions([
                Tables\Actions\Action::make('resend_credentials')
                    ->label('Email Credentials')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Send Login Credentials')
                    ->modalDescription('This will generate a new temporary password and email it to the worker.')
                    ->action(function (Worker $record) {
                        $newPassword = 'Wrk' . rand(100, 999) . '@' . Str::random(3) . '!';
                        $record->user->update([
                            'password' => Hash::make($newPassword),
                            'must_change_password' => true,
                        ]);

                        $record->user->notify(new WorkerCredentialsNotification(
                            name: $record->user->name,
                            email: $record->user->email,
                            password: $newPassword,
                            staffId: $record->staff_id,
                            jobTitle: $record->job_title
                        ));

                        Notification::make()
                            ->title('Credentials Sent!')
                            ->body("New temporary password has been emailed to {$record->user->email}.")
                            ->success()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListWorkers::route('/'),
            'create' => Pages\CreateWorker::route('/create'),
            'edit' => Pages\EditWorker::route('/{record}/edit'),
        ];
    }
}
