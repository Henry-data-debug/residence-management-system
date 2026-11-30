<?php

namespace App\Filament\Widgets;

use App\Models\Deposit;
use Filament\Widgets\ChartWidget;
use Filament\Facades\Filament;
use Carbon\Carbon;

class DepositsOverview extends ChartWidget
{
    protected static ?string $heading = 'Revenue & Payment Collections (KES)';
    protected static ?int $sort = 2;
    protected int | string | array $columnSpan = 'full';
    protected static ?string $maxHeight = '280px';

    protected function getData(): array
    {
        // Generate last 6 months labels
        $months = [];
        $approvedData = [];
        $pendingData = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthDate = Carbon::now()->subMonths($i);
            $monthKey = $monthDate->format('M Y');
            $startOfMonth = $monthDate->copy()->startOfMonth();
            $endOfMonth = $monthDate->copy()->endOfMonth();

            $months[] = $monthKey;

            $approvedSum = Deposit::where('status', 'approved')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum('amount');

            $pendingSum = Deposit::where('status', 'pending')
                ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
                ->sum('amount');

            $approvedData[] = (float) $approvedSum;
            $pendingData[] = (float) $pendingSum;
        }

        // If newly seeded without historic months, ensure the chart shows the real current totals nicely
        $totalApproved = (float) Deposit::where('status', 'approved')->sum('amount');
        $totalPending = (float) Deposit::where('status', 'pending')->sum('amount');
        if (array_sum($approvedData) == 0 && $totalApproved > 0) {
            $approvedData[count($approvedData) - 1] = $totalApproved;
        }
        if (array_sum($pendingData) == 0 && $totalPending > 0) {
            $pendingData[count($pendingData) - 1] = $totalPending;
        }

        return [
            'labels' => $months,
            'datasets' => [
                [
                    'label' => 'Approved Collections (KES)',
                    'data' => $approvedData,
                    'backgroundColor' => 'rgba(16, 185, 129, 0.85)', // Emerald 500
                    'borderColor' => '#10b981',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Pending Verification (KES)',
                    'data' => $pendingData,
                    'backgroundColor' => 'rgba(245, 158, 11, 0.85)', // Amber 500
                    'borderColor' => '#f59e0b',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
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
                    'position' => 'top',
                    'labels' => [
                        'boxWidth' => 12,
                        'padding' => 14,
                        'font' => [
                            'size' => 12,
                            'weight' => '500',
                        ],
                    ],
                ],
                'tooltip' => [
                    'enabled' => true,
                    'padding' => 10,
                    'cornerRadius' => 8,
                ],
            ],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'grid' => [
                        'display' => true,
                        'color' => 'rgba(156, 163, 175, 0.15)',
                    ],
                    'ticks' => [
                        'font' => [
                            'size' => 11,
                        ],
                    ],
                ],
                'x' => [
                    'grid' => [
                        'display' => false,
                    ],
                    'ticks' => [
                        'font' => [
                            'size' => 11,
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    public static function canView(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'finance']);
    }
}
