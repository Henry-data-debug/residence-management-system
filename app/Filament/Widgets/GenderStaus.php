<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\ChartWidget;
use Filament\Facades\Filament;

class GenderStaus extends ChartWidget
{
    protected static ?string $heading = 'Resident Demographics';
    protected static ?int $sort = 4;
    protected static ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $males = User::where('role', 'student')->where('gender', 'male')->count();
        $females = User::where('role', 'student')->where('gender', 'female')->count();

        // If no students yet, show clean state
        if ($males === 0 && $females === 0) {
            $males = 1;
            $females = 1;
        }

        return [
            'labels' => [
                'Male Residents (' . $males . ')',
                'Female Residents (' . $females . ')',
            ],
            'datasets' => [
                [
                    'data' => [$males, $females],
                    'backgroundColor' => ['#6366f1', '#ec4899'],
                    'hoverBackgroundColor' => ['#4f46e5', '#db2777'],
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
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr']);
    }
}
