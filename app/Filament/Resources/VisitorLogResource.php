<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VisitorLogResource\Pages;
use App\Models\User;
use App\Models\VisitorLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

class VisitorLogResource extends Resource
{
    protected static ?string $model = VisitorLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Security & Gate';

    protected static ?string $navigationLabel = 'Visitor Log Book';

    protected static ?string $modelLabel = 'Visitor Entry';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr', 'worker']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Visitor Identification')
                    ->description('Record visitor personal and contact details')
                    ->schema([
                        Forms\Components\TextInput::make('visitor_name')
                            ->label('Visitor Full Name')
                            ->required()
                            ->maxLength(255),

                        Forms\Components\TextInput::make('visitor_phone')
                            ->label('Phone Number (e.g. +254 7XX XXX XXX)')
                            ->tel()
                            ->required()
                            ->maxLength(30),

                        Forms\Components\TextInput::make('visitor_id_number')
                            ->label('National ID / Passport No.')
                            ->maxLength(50)
                            ->nullable(),

                        Forms\Components\Select::make('purpose')
                            ->label('Purpose of Visit')
                            ->options([
                                'Personal Visit' => 'Personal / Social Visit',
                                'Parent / Guardian' => 'Parent / Guardian Visit',
                                'Study Group' => 'Academic / Study Group',
                                'Delivery / Parcel' => 'Delivery / Parcel Handover',
                                'Official Maintenance' => 'Official Contractor / Inspection',
                            ])
                            ->default('Personal Visit')
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Host Resident & Access Times')
                    ->description('Resident being visited and gate check-in/out stamps')
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Resident Student Being Visited')
                            ->options(function () {
                                return User::where('role', 'student')->pluck('name', 'id');
                            })
                            ->searchable()
                            ->nullable(),

                        Forms\Components\TextInput::make('room_number')
                            ->label('Hostel Block & Room')
                            ->placeholder('e.g. Rm 101, Block A')
                            ->maxLength(50)
                            ->nullable(),

                        Forms\Components\DateTimePicker::make('check_in_time')
                            ->label('Gate Check-In Time')
                            ->default(now())
                            ->required(),

                        Forms\Components\DateTimePicker::make('check_out_time')
                            ->label('Gate Check-Out Time')
                            ->nullable(),

                        Forms\Components\Select::make('status')
                            ->label('Visitor Status')
                            ->options([
                                'in_building' => 'Currently Inside Hostel',
                                'checked_out' => 'Checked Out & Left Grounds',
                            ])
                            ->default('in_building')
                            ->required(),

                        Forms\Components\Textarea::make('security_notes')
                            ->label('Security / Guard Observations')
                            ->placeholder('Any badges issued, belongings noted...')
                            ->rows(2)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Search visitor name, phone, ID, student...')
            ->columns([
                Tables\Columns\TextColumn::make('visitor_name')
                    ->label('Visitor')
                    ->weight('bold')
                    ->searchable(['visitor_name', 'visitor_phone', 'visitor_id_number'])
                    ->sortable()
                    ->description(fn (VisitorLog $record) => $record->visitor_phone . ($record->visitor_id_number ? ' • ID: ' . $record->visitor_id_number : '')),

                Tables\Columns\TextColumn::make('student.name')
                    ->label('Visiting Resident')
                    ->placeholder('General / Office')
                    ->description(fn (VisitorLog $record) => $record->room_number ? 'Room ' . $record->room_number : '')
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('purpose')
                    ->label('Purpose')
                    ->colors(['info']),

                Tables\Columns\TextColumn::make('check_in_time')
                    ->label('Time In')
                    ->dateTime('d M, H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('check_out_time')
                    ->label('Time Out')
                    ->dateTime('d M, H:i')
                    ->placeholder('Still Inside')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'in_building' => 'In Hostel',
                        'checked_out' => 'Checked Out',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'success' => 'in_building',
                        'gray' => 'checked_out',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'in_building' => 'Currently Inside',
                        'checked_out' => 'Checked Out',
                    ]),
            ])
            ->actions([
                // Quick Check-out button for gate guard
                Tables\Actions\Action::make('check_out')
                    ->label('Sign Out')
                    ->icon('heroicon-m-arrow-right-on-rectangle')
                    ->color('warning')
                    ->visible(fn (VisitorLog $record) => $record->status === 'in_building')
                    ->action(function (VisitorLog $record) {
                        $record->update([
                            'check_out_time' => now(),
                            'status' => 'checked_out',
                        ]);

                        Notification::make()
                            ->title('Visitor Signed Out')
                            ->body("{$record->visitor_name} checked out at " . now()->format('H:i'))
                            ->success()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListVisitorLogs::route('/'),
            'create' => Pages\CreateVisitorLog::route('/create'),
            'edit' => Pages\EditVisitorLog::route('/{record}/edit'),
        ];
    }
}
