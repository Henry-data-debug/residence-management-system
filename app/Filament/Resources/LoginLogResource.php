<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LoginLogResource\Pages;
use App\Models\LoginLog;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;

class LoginLogResource extends Resource
{
    protected static ?string $model = LoginLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'System Administration';

    protected static ?string $navigationLabel = 'Visit & Login Logs';

    protected static ?string $modelLabel = 'Login Audit Record';

    public static function canViewAny(): bool
    {
        // Accessible strictly to Super Admin
        return Filament::auth()->user()?->role === 'admin';
    }

    public static function canCreate(): bool
    {
        // Immutable audit log — generated automatically by system
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('login_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('User Account')
                    ->placeholder('Unregistered / Attempt')
                    ->weight('bold')
                    ->searchable()
                    ->sortable()
                    ->description(fn (LoginLog $record) => $record->email),

                Tables\Columns\BadgeColumn::make('role')
                    ->label('Role')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'admin' => 'Super Admin',
                        'finance' => 'Finance',
                        'hr' => 'Human Resources',
                        'worker' => 'Hostel Worker',
                        'student' => 'Student Resident',
                        'fmd' => 'Facilities Manager',
                        default => $state ? ucfirst($state) : 'Guest / Attempt',
                    })
                    ->colors([
                        'primary' => 'admin',
                        'success' => 'finance',
                        'warning' => 'hr',
                        'info' => 'worker',
                        'gray' => 'student',
                    ]),

                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP Address')
                    ->badge()
                    ->color('gray')
                    ->fontFamily('mono')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('IP address copied to clipboard'),

                Tables\Columns\TextColumn::make('user_agent')
                    ->label('Device / Browser')
                    ->limit(35)
                    ->tooltip(fn (LoginLog $record) => $record->user_agent)
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Access Result')
                    ->colors([
                        'success' => 'successful',
                        'danger' => 'failed',
                    ])
                    ->icons([
                        'heroicon-m-check-circle' => 'successful',
                        'heroicon-m-x-circle' => 'failed',
                    ]),

                Tables\Columns\TextColumn::make('login_at')
                    ->label('Timestamp')
                    ->dateTime('d M Y, H:i:s')
                    ->description(fn (LoginLog $record) => $record->login_at?->diffForHumans())
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->options([
                        'admin' => 'Super Admin',
                        'finance' => 'Finance',
                        'hr' => 'Human Resources',
                        'worker' => 'Hostel Worker',
                        'student' => 'Student',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'successful' => 'Successful Login',
                        'failed' => 'Failed Attempt',
                    ]),
            ])
            ->actions([
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLoginLogs::route('/'),
        ];
    }
}
