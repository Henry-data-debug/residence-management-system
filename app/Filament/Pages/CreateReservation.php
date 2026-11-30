<?php

namespace App\Filament\Pages;

use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Facades\Filament;
use App\Models\Reservation;
use App\Models\Deposit;
use App\Models\Room;
use App\Models\Apartment;
use Filament\Forms\Concerns\InteractsWithForms;

class CreateReservation extends Page implements HasForms
{
    use InteractsWithForms;

    public ?array $data = [];
    public ?string $selectedApartmentType = null;

    protected static ?string $navigationIcon = 'heroicon-o-bookmark-square';

    protected static string $view = 'filament.pages.create-reservation';

    protected static ?string $navigationLabel = 'Book a Room';

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user() && auth()->user()->role === 'student'; 
    }

    public function mount(): void
    {
        $this->form->fill(); 
    }

    public function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema($this->getFormSchema())
            ->statePath('data');
    }

    protected function getFormSchema(): array
    {
        $userGender = Filament::auth()->user()->gender ?? 'male';

        return [
            Forms\Components\Section::make('Room & Semester Selection')
                ->schema([
                    Forms\Components\Select::make('program')
                        ->label('Academic Program')
                        ->required()
                        ->options([
                            'UG' => 'Undergraduate (UG)',
                            'APP' => 'Academic Preparatory Program (APP)',
                        ])
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set) {
                            $set('semester', null);
                            $set('room_price', null);
                        }),

                    Forms\Components\Select::make('semester')
                        ->label('Semester / Term')
                        ->required()
                        ->options([
                            'fall' => 'Fall Semester',
                            'winter' => 'Winter Term',
                            'spring' => 'Spring Semester',
                            'summer' => 'Summer Term',
                        ])
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            $program = $get('program');
                            $roomType = $get('apartment_type');
                            if ($program && $state && $roomType) {
                                $price = $this->getPrice($program, $state, $roomType);
                                $set('room_price', $price);
                            }
                        }),

                    Forms\Components\Select::make('apartment_type')
                        ->label('Apartment Type')
                        ->required()
                        ->options([
                            'economy' => 'Economy (3 Students / Room)',
                            'standard' => 'Standard (2 Students / Room)',
                            'private' => 'Private (Single Room)',
                        ])
                        ->reactive()
                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                            $program = $get('program');
                            $semester = $get('semester');
                            if ($program && $semester && $state) {
                                $price = $this->getPrice($program, $semester, $state);
                                $set('room_price', $price);
                            }
                        }),

                    Forms\Components\Select::make('room_id')
                        ->label('Available Room')
                        ->disabled(fn($get) => $get('apartment_type') == null)
                        ->options(function ($get) use ($userGender) {
                            return Room::with('apartment')
                                ->where('is_available', true)
                                ->whereHas('apartment', function ($query) use ($userGender, $get) {
                                    $query->where('gender', $userGender)->where('apartment_type', $get('apartment_type'));
                                })
                                ->get()
                                ->mapWithKeys(function ($room) {
                                    return [
                                        $room->id => "Apt {$room->apartment->number} (Floor {$room->apartment->floor}) — Room {$room->room_number}",
                                    ];
                                });
                        })
                        ->required()
                        ->searchable(),

                    Forms\Components\TextInput::make('room_price')
                        ->label('Hostel Fee (KES)')
                        ->disabled()
                        ->dehydrated()
                        ->columnSpanFull(),

                    Forms\Components\TextInput::make('year')
                        ->label('Academic Year')
                        ->required()
                        ->numeric()
                        ->minValue(2024)
                        ->maxValue(2030)
                        ->default('2026'),
                ])->columns(2),

            Forms\Components\Section::make('Payment Information (Finance Verification)')
                ->description('Provide your payment details so Finance can verify and confirm your booking')
                ->schema([
                    Forms\Components\Select::make('payment_method')
                        ->label('Payment Method')
                        ->options([
                            'mpesa' => 'M-Pesa (Paybill / Till / Send Money)',
                            'bank_transfer' => 'Bank Transfer / Deposit Slip',
                            'cash' => 'Cash Office',
                        ])
                        ->default('mpesa')
                        ->required(),

                    Forms\Components\TextInput::make('transaction_code')
                        ->label('M-Pesa Transaction Code / Bank Slip Ref')
                        ->placeholder('e.g. QKH789012')
                        ->required()
                        ->maxLength(50),
                ])->columns(2),
        ];
    }

    public function submit()
    {
        $data = $this->form->getState();
        $user = Filament::auth()->user();

        // 1. Create room reservation
        $reservation = Reservation::create([
            'user_id' => $user->id,
            'room_id' => $data['room_id'],
            'semester' => $data['semester'],
            'year' => $data['year'],
            'status' => 'pending',
        ]);

        // 2. Parse price in KES
        $rawPrice = $data['room_price'] ?? '0';
        $amount = (float) filter_var(str_replace(',', '', $rawPrice), FILTER_SANITIZE_NUMBER_FLOAT, FILTER_FLAG_ALLOW_FRACTION);

        // 3. Create invoice for Finance verification
        Deposit::create([
            'user_id' => $user->id,
            'reservation_id' => $reservation->id,
            'amount' => $amount > 0 ? $amount : 15000.00,
            'currency' => 'KES',
            'payment_method' => $data['payment_method'] ?? 'mpesa',
            'transaction_code' => $data['transaction_code'] ?? null,
            'date' => now()->toDateString(),
            'status' => 'pending',
            'notes' => "Hostel booking payment for Semester {$data['semester']} {$data['year']}",
        ]);

        Notification::make()
            ->title('Reservation & Payment Submitted!')
            ->body('Your booking request and payment reference have been sent to Finance for verification.')
            ->success()
            ->send();

        $this->form->fill(); 
    }

    private function getPrice(string $program, string $semester, string $apartmentType): string
    {
        $priceData = \App\Models\ApartmentPrices::where('apartment_type', $apartmentType)->first();
    
        if (!$priceData) {
            return 'KSh 15,000.00';
        }
    
        $column = match ($program) {
            'UG' => match ($semester) {
                'fall', 'spring' => 'ug_semester_price',
                'winter' => 'winter_price',
                'summer' => 'summer_price',
                default => 'ug_semester_price',
            },
            'APP' => match ($semester) {
                'fall', 'spring' => 'app_semester_price',
                'winter' => 'winter_price',
                'summer' => 'summer_price',
                default => 'app_semester_price',
            },
            default => 'ug_semester_price',
        };
    
        $amount = $priceData->{$column} ?? 15000;
        return 'KSh ' . number_format((float)$amount, 2);
    }
}
