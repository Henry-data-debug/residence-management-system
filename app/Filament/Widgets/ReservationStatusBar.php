<?php

namespace App\Filament\Widgets;

use App\Models\Room;
use App\Models\Reservation;
use Filament\Widgets\ChartWidget;
use Filament\Facades\Filament;

class ReservationStatusBar extends ChartWidget
{
    protected static ?string $heading = 'Room Occupancy & Allocation';
    protected static ?int $sort = 3;
    protected static ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $occupied = Room::where('is_available', false)->count();
        $available = Room::where('is_available', true)->count();

        // If no rooms have been marked yet, ensure clean representation
        if ($occupied === 0 && $available === 0) {
            $available = 1;
        }

        return [
            'labels' => [
                'Occupied (' . $occupied . ')',
                'Available for Booking (' . $available . ')',
            ],
            'datasets' => [
                [
                    'data' => [$occupied, $available],
                    'backgroundColor' => ['#3b82f6', '#10b981'],
                    'hoverBackgroundColor' => ['#2563eb', '#059669'],
                    'borderWidth' => 2,
                    'borderColor' => '#ffffff',
                ],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'responsive' => true,
            'maintainAspectRatio' => false,
            'plugins' => [
                'legend' => [
                    'display' => true,
                    'position' => 'bottom',
                    'labels' => [
                        'boxWidth' => 12,
                        'padding' => 14,
                        'font' => [
                            'size' => 12,
                        ],
                    ],
                ],
            ],
            'scales' => [
                'x' => [
                    'display' => false,
                    'grid' => ['display' => false],
                    'ticks' => ['display' => false],
                ],
                'y' => [
                    'display' => false,
                    'grid' => ['display' => false],
                    'ticks' => ['display' => false],
                ],
            ],
            'cutout' => '72%',
        ];
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    public static function canView(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'finance', 'hr']);
    }
}
