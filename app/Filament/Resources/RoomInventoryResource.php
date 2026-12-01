<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoomInventoryResource\Pages;
use App\Models\Room;
use App\Models\RoomInventory;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;

class RoomInventoryResource extends Resource
{
    protected static ?string $model = RoomInventory::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationGroup = 'Hostel Management';

    protected static ?string $navigationLabel = 'Room Inventory & Check-In/Out';

    protected static ?string $modelLabel = 'Room Inventory Checklist';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr', 'worker']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Inspection & Resident Context')
                    ->description('Select the room, resident student, and inspection type')
                    ->schema([
                        Forms\Components\Select::make('room_id')
                            ->label('Hostel Room')
                            ->options(function () {
                                return Room::with('apartment')->get()->mapWithKeys(function ($room) {
                                    $apt = $room->apartment?->number ?? 'N/A';
                                    return [$room->id => "Room {$room->room_number} (Apt {$apt})"];
                                });
                            })
                            ->searchable()
                            ->required(),

                        Forms\Components\Select::make('student_id')
                            ->label('Resident Student')
                            ->options(function () {
                                return User::where('role', 'student')->pluck('name', 'id');
                            })
                            ->searchable()
                            ->nullable(),

                        Forms\Components\Select::make('inspection_type')
                            ->label('Inspection Type')
                            ->options([
                                'check_in' => 'Check-In Handover Inspection',
                                'check_out' => 'Check-Out Clearance Inspection',
                                'routine' => 'Mid-Semester Routine Audit',
                            ])
                            ->default('check_in')
                            ->required(),

                        Forms\Components\DatePicker::make('inspection_date')
                            ->label('Inspection Date')
                            ->default(now())
                            ->required(),
                    ])->columns(2),

                Forms\Components\Section::make('Furnishings & Room Items Checklist')
                    ->description('Inspect and rate the physical condition of all room assets')
                    ->schema([
                        Forms\Components\Select::make('mattress_condition')
                            ->label('Mattress Condition')
                            ->options([
                                'good' => 'Good / Clean',
                                'fair' => 'Fair (Minor Wear)',
                                'damaged' => 'Damaged / Torn / Stained',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('bed_frame_condition')
                            ->label('Bed Frame')
                            ->options([
                                'good' => 'Good Condition',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Damaged / Broken Slat',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('study_desk_condition')
                            ->label('Study Desk')
                            ->options([
                                'good' => 'Good Condition',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Damaged / Scratched',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('study_chair_condition')
                            ->label('Study Chair')
                            ->options([
                                'good' => 'Good Condition',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Broken / Unstable',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('wardrobe_condition')
                            ->label('Wardrobe / Closet')
                            ->options([
                                'good' => 'Good (Hinges & Handles intact)',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Broken Door / Lock damaged',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('curtains_condition')
                            ->label('Curtains & Rods')
                            ->options([
                                'good' => 'Clean & Mounted',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Torn / Missing hooks',
                                'missing' => 'Missing',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Select::make('electrical_fixtures_condition')
                            ->label('Electrical / Sockets & Lights')
                            ->options([
                                'good' => 'All Lights & Sockets Working',
                                'fair' => 'Fair Condition',
                                'damaged' => 'Broken Socket / Blown Bulb',
                            ])
                            ->default('good')
                            ->required(),

                        Forms\Components\Toggle::make('keys_issued')
                            ->label('Room & Wardrobe Keys Issued / Handed Over')
                            ->default(true)
                            ->inline(false),
                    ])->columns(2),

                Forms\Components\Section::make('Sign-off, Financial Clearance & Fines')
                    ->description('Record damages to deduct from deposit and student sign-off')
                    ->schema([
                        Forms\Components\TextInput::make('damage_fee')
                            ->label('Damage Fine / Repair Cost (KES)')
                            ->numeric()
                            ->prefix('KSh')
                            ->default(0.00)
                            ->helperText('Deducted from student caution deposit if damages exist'),

                        Forms\Components\Select::make('status')
                            ->label('Overall Clearance Status')
                            ->options([
                                'passed' => 'Passed / Fully Cleared',
                                'action_required' => 'Action Required (Damages Noted)',
                                'cleared' => 'Cleared for Check-Out',
                            ])
                            ->default('passed')
                            ->required(),

                        Forms\Components\Toggle::make('student_signature_confirmed')
                            ->label('Student Confirmed & Signed Physical Form')
                            ->default(true)
                            ->inline(false),

                        Forms\Components\Textarea::make('remarks')
                            ->label('Inspection Remarks / Specific Damage Details')
                            ->placeholder('e.g. Mattress cover clean, study desk has minor scratch on left corner.')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Search room, student name, or phone...')
            ->columns([
                Tables\Columns\TextColumn::make('room.room_number')
                    ->label('Room')
                    ->formatStateUsing(fn (RoomInventory $record) => 'Rm ' . ($record->room?->room_number ?? 'N/A') . ' (Apt ' . ($record->room?->apartment?->number ?? 'N/A') . ')')
                    ->weight('bold')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('student.name')
                    ->label('Resident Student')
                    ->description(fn (RoomInventory $record) => $record->student?->phone_number ?? '')
                    ->placeholder('Unassigned Room')
                    ->searchable(['name', 'phone_number']),

                Tables\Columns\BadgeColumn::make('inspection_type')
                    ->label('Inspection')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'check_in' => 'Check-In',
                        'check_out' => 'Check-Out',
                        'routine' => 'Routine Audit',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'primary' => 'check_in',
                        'warning' => 'check_out',
                        'info' => 'routine',
                    ]),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'passed',
                        'danger' => 'action_required',
                        'info' => 'cleared',
                    ]),

                Tables\Columns\TextColumn::make('damage_fee')
                    ->label('Damage Fine')
                    ->formatStateUsing(fn (string $state): string => 'KSh ' . number_format((float) $state, 2))
                    ->color(fn (string $state) => (float) $state > 0 ? 'danger' : 'gray')
                    ->sortable(),

                Tables\Columns\IconColumn::make('keys_issued')
                    ->label('Keys OK')
                    ->boolean(),

                Tables\Columns\TextColumn::make('inspection_date')
                    ->label('Date')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('inspection_type')
                    ->options([
                        'check_in' => 'Check-In',
                        'check_out' => 'Check-Out',
                        'routine' => 'Routine Audit',
                    ]),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'passed' => 'Passed / Cleared',
                        'action_required' => 'Action Required',
                        'cleared' => 'Cleared for Check-Out',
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
            'index' => Pages\ListRoomInventories::route('/'),
            'create' => Pages\CreateRoomInventory::route('/create'),
            'edit' => Pages\EditRoomInventory::route('/{record}/edit'),
        ];
    }
}
