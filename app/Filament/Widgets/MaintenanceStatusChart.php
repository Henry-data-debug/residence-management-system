<?php

namespace App\Filament\Widgets;

use App\Models\Maintenance;
use Filament\Widgets\ChartWidget;
use Filament\Facades\Filament;

class MaintenanceStatusChart extends ChartWidget
{
    protected static ?string $heading = 'Hostel Repairs & Maintenance';
    protected static ?int $sort = 5;
    protected static ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $user = Filament::auth()->user();
        $query = Maintenance::query();

        // If worker is logged in, show only their assigned tickets
        if ($user?->role === 'worker') {
            $query->where('assigned_to', $user->id);
        }

        $pending = (clone $query)->where('status', 'pending')->count();
        $inProgress = (clone $query)->where('status', 'in_progress')->count();
        $completed = (clone $query)->where('status', 'completed')->count();

        // If all 0, provide clean base placeholder
        if ($pending === 0 && $inProgress === 0 && $completed === 0) {
            $completed = 1;
        }

        return [
            'labels' => [
                'Pending Review (' . $pending . ')',
                'In Progress (' . $inProgress . ')',
                'Resolved (' . $completed . ')',
            ],
            'datasets' => [
                [
                    'data' => [$pending, $inProgress, $completed],
                    'backgroundColor' => ['#ef4444', '#f59e0b', '#10b981'],
                    'hoverBackgroundColor' => ['#dc2626', '#d97706', '#059669'],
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
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'hr', 'worker']);
    }
}
