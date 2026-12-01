<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CurfewLogResource\Pages;
use App\Models\CurfewLog;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;

class CurfewLogResource extends Resource
{
    protected static ?string $model = CurfewLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationGroup = 'Security & Gate';

    protected static ?string $navigationLabel = 'Curfew & Late Arrivals';

    protected static ?string $modelLabel = 'Curfew Log';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr', 'worker']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Student Late Return Details')
                    ->description('Record students returning past official hostel curfew')
                    ->schema([
                        Forms\Components\Select::make('student_id')
                            ->label('Resident Student')
                            ->options(function () {
                                return User::where('role', 'student')->pluck('name', 'id');
                            })
                            ->searchable()
                            ->required(),

                        Forms\Components\DateTimePicker::make('entry_time')
                            ->label('Actual Entry Time')
                            ->default(now())
                            ->required(),

                        Forms\Components\TextInput::make('curfew_limit')
                            ->label('Hostel Curfew Cutoff Time')
                            ->default('22:00')
                            ->required(),

                        Forms\Components\TextInput::make('minutes_late')
                            ->label('Minutes Past Curfew')
                            ->numeric()
                            ->default(20)
                            ->required(),

                        Forms\Components\Select::make('disciplinary_action')
                            ->label('Disciplinary Action Taken')
                            ->options([
                                'Warning' => 'Official Warning Recorded',
                                'Fine' => 'Late Entry Fine Imposed',
                                'Dean Referral' => 'Referred to Dean / Warden Disciplinary Committee',
                                'Excused' => 'Authorized Academic Pass / Medical Emergency',
                            ])
                            ->default('Warning')
                            ->required(),

                        Forms\Components\Textarea::make('reason')
                            ->label('Student Explanation / Reason for Delay')
                            ->placeholder('e.g. Late lab session at university campus; heavy traffic.')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Search student name or phone...')
            ->columns([
                Tables\Columns\TextColumn::make('student.name')
                    ->label('Resident Student')
                    ->weight('bold')
                    ->sortable()
                    ->searchable(['name', 'phone_number'])
                    ->description(fn (CurfewLog $record) => $record->student?->phone_number ?? ''),

                Tables\Columns\TextColumn::make('entry_time')
                    ->label('Entry Date & Time')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('minutes_late')
                    ->label('Late By')
                    ->formatStateUsing(fn ($state) => "{$state} mins late")
                    ->colors([
                        'warning' => fn ($state): bool => (int) $state <= 30,
                        'danger' => fn ($state): bool => (int) $state > 30,
                    ]),

                Tables\Columns\TextColumn::make('reason')
                    ->label('Reason')
                    ->limit(40)
                    ->tooltip(fn (CurfewLog $record) => $record->reason),

                Tables\Columns\BadgeColumn::make('disciplinary_action')
                    ->label('Action')
                    ->colors([
                        'warning' => 'Warning',
                        'danger' => 'Fine',
                        'danger' => 'Dean Referral',
                        'success' => 'Excused',
                    ]),

                Tables\Columns\TextColumn::make('recordedBy.name')
                    ->label('Logged By')
                    ->placeholder('Gate Security'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('disciplinary_action')
                    ->options([
                        'Warning' => 'Warning',
                        'Fine' => 'Fine',
                        'Dean Referral' => 'Dean Referral',
                        'Excused' => 'Excused',
                    ]),
            ])
            ->actions([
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
            'index' => Pages\ListCurfewLogs::route('/'),
            'create' => Pages\CreateCurfewLog::route('/create'),
            'edit' => Pages\EditCurfewLog::route('/{record}/edit'),
        ];
    }
}
