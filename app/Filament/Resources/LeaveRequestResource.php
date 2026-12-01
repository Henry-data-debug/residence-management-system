<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LeaveRequestResource\Pages;
use App\Models\LeaveRequest;
use App\Models\Worker;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class LeaveRequestResource extends Resource
{
    protected static ?string $model = LeaveRequest::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Human Resources';

    protected static ?string $navigationLabel = 'Staff Leaves & Off-Duty';

    protected static ?string $modelLabel = 'Leave Request';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr', 'worker']);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = Filament::auth()->user();

        // Workers only see their own leave requests
        if ($user?->role === 'worker') {
            $query->where('user_id', $user->id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = Filament::auth()->user();
        $isHRorAdmin = in_array($user?->role, ['admin', 'hr', 'fmd']);

        return $form
            ->schema([
                Forms\Components\Section::make('Leave Application Details')
                    ->description('Specify the leave dates, category, and reason')
                    ->schema([
                        Forms\Components\Select::make('worker_id')
                            ->label('Employee / Worker')
                            ->options(function () use ($user, $isHRorAdmin) {
                                if (!$isHRorAdmin && $user?->worker) {
                                    return [$user->worker->id => $user->name . ' (' . ($user->worker->job_title ?? 'Staff') . ')'];
                                }
                                return Worker::with('user')->get()->mapWithKeys(function ($w) {
                                    return [$w->id => ($w->user->name ?? 'Staff') . ' - ' . ($w->job_title ?? 'Staff') . ' [' . ($w->department ?? 'General') . ']'];
                                });
                            })
                            ->default(fn () => $user?->worker?->id)
                            ->required()
                            ->disabled(!$isHRorAdmin)
                            ->dehydrated(),

                        Forms\Components\Select::make('leave_type')
                            ->label('Leave Category')
                            ->options([
                                'annual' => 'Annual Leave',
                                'sick' => 'Sick / Medical Leave',
                                'compassionate' => 'Compassionate Leave',
                                'emergency' => 'Emergency Leave',
                                'unpaid' => 'Unpaid Time Off',
                            ])
                            ->default('annual')
                            ->required(),

                        Forms\Components\DatePicker::make('start_date')
                            ->label('Start Date')
                            ->required()
                            ->default(now()),

                        Forms\Components\DatePicker::make('end_date')
                            ->label('End Date')
                            ->required()
                            ->afterOrEqual('start_date')
                            ->default(now()->addDays(3)),

                        Forms\Components\Textarea::make('reason')
                            ->label('Reason for Leave')
                            ->placeholder('Briefly explain reason for absence...')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('HR Approval & Decision')
                    ->description('Manager review and approval determination')
                    ->visible($isHRorAdmin)
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->label('Decision Status')
                            ->options([
                                'pending' => 'Pending Review',
                                'approved' => 'Approved',
                                'rejected' => 'Rejected',
                            ])
                            ->default('pending')
                            ->required(),

                        Forms\Components\Textarea::make('review_notes')
                            ->label('HR Review Notes / Comments')
                            ->placeholder('e.g. Approved. Duty covered by John Kamau.')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $user = Filament::auth()->user();
        $isHRorAdmin = in_array($user?->role, ['admin', 'hr', 'fmd']);

        return $table
            ->searchPlaceholder('Search worker name or phone...')
            ->columns([
                Tables\Columns\TextColumn::make('worker.user.name')
                    ->label('Staff Member')
                    ->searchable(['name', 'phone_number', 'email'])
                    ->sortable()
                    ->weight('bold')
                    ->description(fn (LeaveRequest $record) => ($record->worker?->user?->phone_number ?? '') . ' • ' . ($record->worker?->job_title ?? 'Staff')),

                Tables\Columns\BadgeColumn::make('leave_type')
                    ->label('Leave Type')
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'annual' => 'Annual Leave',
                        'sick' => 'Sick Leave',
                        'compassionate' => 'Compassionate',
                        'emergency' => 'Emergency',
                        'unpaid' => 'Unpaid',
                        default => ucfirst($state),
                    })
                    ->colors([
                        'primary' => 'annual',
                        'warning' => 'sick',
                        'info' => 'compassionate',
                        'danger' => 'emergency',
                        'gray' => 'unpaid',
                    ]),

                Tables\Columns\TextColumn::make('start_date')
                    ->label('Period')
                    ->formatStateUsing(fn (LeaveRequest $record) => $record->start_date->format('d M Y') . ' — ' . $record->end_date->format('d M Y'))
                    ->description(fn (LeaveRequest $record) => $record->start_date->diffInDays($record->end_date) + 1 . ' day(s) duration'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'warning' => 'pending',
                        'success' => 'approved',
                        'danger' => 'rejected',
                    ])
                    ->icons([
                        'heroicon-m-clock' => 'pending',
                        'heroicon-m-check-circle' => 'approved',
                        'heroicon-m-x-circle' => 'rejected',
                    ]),

                Tables\Columns\TextColumn::make('reviewer.name')
                    ->label('Reviewed By')
                    ->placeholder('Pending HR')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Requested On')
                    ->dateTime('d M Y, H:i')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending Review',
                        'approved' => 'Approved',
                        'rejected' => 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('leave_type')
                    ->options([
                        'annual' => 'Annual Leave',
                        'sick' => 'Sick Leave',
                        'compassionate' => 'Compassionate',
                        'emergency' => 'Emergency',
                    ]),
            ])
            ->actions([
                // Quick Approve Action for HR
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-m-check')
                    ->color('success')
                    ->visible(fn (LeaveRequest $record) => $isHRorAdmin && $record->status !== 'approved')
                    ->requiresConfirmation()
                    ->modalHeading('Approve Leave Request')
                    ->modalDescription('Approving this leave will mark the worker as On-Leave during the specified period.')
                    ->action(function (LeaveRequest $record) {
                        $record->update([
                            'status' => 'approved',
                            'reviewed_by' => Filament::auth()->id(),
                        ]);

                        // If today is within leave period, update worker status
                        if (now()->between($record->start_date->startOfDay(), $record->end_date->endOfDay())) {
                            $record->worker?->update(['status' => 'on_leave']);
                        }

                        Notification::make()
                            ->title('Leave Request Approved')
                            ->body('Leave has been approved successfully.')
                            ->success()
                            ->send();
                    }),

                // Quick Reject Action for HR
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-m-x-mark')
                    ->color('danger')
                    ->visible(fn (LeaveRequest $record) => $isHRorAdmin && $record->status !== 'rejected')
                    ->form([
                        Forms\Components\Textarea::make('review_notes')
                            ->label('Reason for Rejection')
                            ->required(),
                    ])
                    ->action(function (LeaveRequest $record, array $data) {
                        $record->update([
                            'status' => 'rejected',
                            'review_notes' => $data['review_notes'],
                            'reviewed_by' => Filament::auth()->id(),
                        ]);

                        Notification::make()
                            ->title('Leave Request Rejected')
                            ->warning()
                            ->send();
                    }),

                Tables\Actions\EditAction::make(),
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
            'index' => Pages\ListLeaveRequests::route('/'),
            'create' => Pages\CreateLeaveRequest::route('/create'),
            'edit' => Pages\EditLeaveRequest::route('/{record}/edit'),
        ];
    }
}
