<?php

namespace App\Filament\Resources;

use App\Filament\Resources\DepositResource\Pages;
use App\Models\Deposit;
use App\Models\Reservation;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;

class DepositResource extends Resource
{
    protected static ?string $model = Deposit::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Fees & Payments (KES)';

    protected static ?string $modelLabel = 'Payment';

    public static function canViewAny(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'finance']);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('user', 'name', fn ($query) => $query->where('role', 'student'))
                    ->label('Student Name')
                    ->searchable()
                    ->required(),

                Forms\Components\Select::make('reservation_id')
                    ->relationship('reservation', 'id')
                    ->label('Linked Room Reservation')
                    ->options(function () {
                        return Reservation::with(['user', 'room.apartment'])
                            ->get()
                            ->mapWithKeys(function ($r) {
                                $apt = $r->room?->apartment?->number ?? 'N/A';
                                $rm = $r->room?->room_number ?? 'N/A';
                                return [$r->id => "{$r->user->name} — Apt {$apt}, Rm {$rm} ({$r->semester} {$r->year})"];
                            });
                    })
                    ->searchable()
                    ->nullable(),

                Forms\Components\TextInput::make('amount')
                    ->label('Amount (KES)')
                    ->prefix('KSh')
                    ->numeric()
                    ->required(),

                Forms\Components\Select::make('payment_method')
                    ->options([
                        'mpesa' => 'M-Pesa Express / Paybill',
                        'bank_transfer' => 'Bank Transfer / Deposit Slip',
                        'cash' => 'Cash Office',
                        'card' => 'Debit / Credit Card',
                    ])
                    ->default('mpesa')
                    ->required(),

                Forms\Components\TextInput::make('transaction_code')
                    ->label('M-Pesa Ref / Transaction #')
                    ->placeholder('e.g. QKH8927110')
                    ->maxLength(50),

                Forms\Components\DatePicker::make('date')
                    ->label('Payment Date')
                    ->default(now())
                    ->required(),

                Forms\Components\Select::make('status')
                    ->options([
                        'pending' => 'Pending Verification',
                        'approved' => 'Approved / Paid',
                        'rejected' => 'Rejected',
                    ])
                    ->default('pending')
                    ->required(),

                Forms\Components\Textarea::make('notes')
                    ->label('Internal Notes / Receipt Details')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchPlaceholder('Search name, phone, M-Pesa ref...')
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Student')
                    ->description(fn (Deposit $record) => $record->user?->phone_number ?? '')
                    ->sortable()
                    ->searchable(['name', 'phone_number', 'email']),

                Tables\Columns\TextColumn::make('user.phone_number')
                    ->label('Phone')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                Tables\Columns\TextColumn::make('amount')
                    ->label('Amount')
                    ->formatStateUsing(fn ($state) => 'KSh ' . number_format((float)$state, 2))
                    ->sortable(),

                Tables\Columns\TextColumn::make('payment_method')
                    ->label('Method')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'mpesa' => 'success',
                        'bank_transfer' => 'info',
                        'cash' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'mpesa' => 'M-Pesa',
                        'bank_transfer' => 'Bank Transfer',
                        'cash' => 'Cash Office',
                        'card' => 'Card',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('transaction_code')
                    ->label('Ref / Code')
                    ->searchable()
                    ->copyable()
                    ->placeholder('No reference'),

                Tables\Columns\TextColumn::make('date')
                    ->label('Date')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'pending' => 'warning',
                        'rejected' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                Tables\Filters\Filter::make('date_range')
                    ->label('Payment Date Range')
                    ->form([
                        Forms\Components\DatePicker::make('date_from')
                            ->label('From Date'),
                        Forms\Components\DatePicker::make('date_until')
                            ->label('Until Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['date_until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    }),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'pending' => 'Pending Verification',
                        'approved' => 'Approved / Paid',
                        'rejected' => 'Rejected',
                    ]),
                Tables\Filters\SelectFilter::make('payment_method')
                    ->label('Payment Method')
                    ->options([
                        'mpesa' => 'M-Pesa',
                        'bank_transfer' => 'Bank Transfer',
                        'cash' => 'Cash',
                        'card' => 'Card',
                    ]),
                Tables\Filters\Filter::make('amount_range')
                    ->label('Amount Range (KES)')
                    ->form([
                        Forms\Components\TextInput::make('min_amount')
                            ->label('Min Amount (KES)')
                            ->numeric()
                            ->prefix('KSh'),
                        Forms\Components\TextInput::make('max_amount')
                            ->label('Max Amount (KES)')
                            ->numeric()
                            ->prefix('KSh'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['min_amount'] ?? null,
                                fn (Builder $query, $min): Builder => $query->where('amount', '>=', $min),
                            )
                            ->when(
                                $data['max_amount'] ?? null,
                                fn (Builder $query, $max): Builder => $query->where('amount', '<=', $max),
                            );
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Deposit $record) => $record->status !== 'approved')
                    ->requiresConfirmation()
                    ->action(function (Deposit $record) {
                        $record->update(['status' => 'approved']);
                        $record->user->update(['has_deposit' => true]);

                        if ($record->reservation_id) {
                            $record->reservation()->update(['status' => 'completed']);
                        }

                        Notification::make()
                            ->title('Payment Approved')
                            ->body("KSh " . number_format($record->amount, 2) . " verified. Reservation and student deposit marked active.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Deposit $record) => $record->status === 'pending')
                    ->requiresConfirmation()
                    ->action(function (Deposit $record) {
                        $record->update(['status' => 'rejected']);
                        Notification::make()
                            ->title('Payment Rejected')
                            ->warning()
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
            'index' => Pages\ListDeposits::route('/'),
        ];
    }
}
