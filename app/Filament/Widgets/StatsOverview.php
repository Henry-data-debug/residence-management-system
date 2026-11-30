<?php

namespace App\Filament\Widgets;

use App\Models\Deposit;
use App\Models\Inspection;
use App\Models\Maintenance;
use App\Models\Reservation;
use App\Models\Room;
use App\Models\User;
use App\Models\Worker;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Filament\Facades\Filament;

class StatsOverview extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $user = Filament::auth()->user();
        $role = $user?->role ?? '';

        $totalCollected = Deposit::where('status', 'approved')->sum('amount');
        $pendingPayments = Deposit::where('status', 'pending')->sum('amount');
        $availableRooms = Room::where('is_available', true)->count();
        $totalRooms = Room::count();
        $activeWorkers = Worker::where('status', 'active')->count();
        $openMaintenance = Maintenance::whereIn('status', ['pending', 'in_progress'])->count();
        $totalStudents = User::where('role', 'student')->count();

        // If worker logs in, show worker-specific stats
        if ($role === 'worker') {
            $myTasks = Maintenance::where('assigned_to', $user->id)->whereIn('status', ['pending', 'in_progress'])->count();
            $myCompleted = Maintenance::where('assigned_to', $user->id)->where('status', 'completed')->count();
            return [
                Stat::make('Assigned Work Orders', $myTasks)
                    ->description('Pending / In progress jobs assigned to you')
                    ->descriptionIcon('heroicon-m-wrench')
                    ->color($myTasks > 0 ? 'warning' : 'success'),
                Stat::make('Completed Jobs', $myCompleted)
                    ->description('Tasks resolved by you')
                    ->descriptionIcon('heroicon-m-check-badge')
                    ->color('success'),
                Stat::make('Hostel Block', $user->worker?->assigned_block ?? 'General')
                    ->description($user->worker?->job_title ?? 'Staff')
                    ->descriptionIcon('heroicon-m-building-office')
                    ->color('primary'),
            ];
        }

        // Finance role sees finance-centric stats
        if ($role === 'finance') {
            return [
                Stat::make('Total Collections (KES)', 'KSh ' . number_format($totalCollected, 2))
                    ->description('Total approved student deposits & fees')
                    ->descriptionIcon('heroicon-m-banknotes')
                    ->color('success'),
                Stat::make('Pending Verifications', 'KSh ' . number_format($pendingPayments, 2))
                    ->description(Deposit::where('status', 'pending')->count() . ' pending M-Pesa / Bank transactions')
                    ->descriptionIcon('heroicon-m-clock')
                    ->color('warning'),
                Stat::make('Student Residents', $totalStudents)
                    ->description(User::where('role', 'student')->where('has_deposit', true)->count() . ' paid deposits')
                    ->descriptionIcon('heroicon-m-user-group')
                    ->color('info'),
            ];
        }

        // HR role sees workforce stats
        if ($role === 'hr') {
            $pendingLeaves = \App\Models\LeaveRequest::where('status', 'pending')->count();
            return [
                Stat::make('Total Staff / Workers', Worker::count())
                    ->description("{$activeWorkers} Active employees")
                    ->descriptionIcon('heroicon-m-user-group')
                    ->color('success'),
                Stat::make('Staff on Leave', Worker::where('status', 'on_leave')->count())
                    ->description($pendingLeaves > 0 ? "{$pendingLeaves} pending leave approval(s)" : 'All active staff available')
                    ->descriptionIcon('heroicon-m-calendar')
                    ->color($pendingLeaves > 0 ? 'warning' : 'info'),
                Stat::make('Open Maintenance Jobs', $openMaintenance)
                    ->description('Active tasks assigned to technicians')
                    ->descriptionIcon('heroicon-m-wrench')
                    ->color('info'),
            ];
        }

        // Super Admin & FMD see full panoramic overview
        return [
            Stat::make('Total Revenue (KES)', 'KSh ' . number_format($totalCollected, 2))
                ->description('Pending verification: KSh ' . number_format($pendingPayments, 2))
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('success'),

            Stat::make('Room Occupancy', ($totalRooms - $availableRooms) . " / {$totalRooms}")
                ->description("{$availableRooms} rooms available for booking")
                ->descriptionIcon('heroicon-m-home-modern')
                ->color($availableRooms > 0 ? 'primary' : 'danger'),

            Stat::make('Workforce & Staff', "{$activeWorkers} Active")
                ->description(Worker::count() . ' total registered employees')
                ->descriptionIcon('heroicon-m-user-group')
                ->color('info'),

            Stat::make('Open Work Orders', $openMaintenance)
                ->description(Maintenance::where('status', 'pending')->count() . ' unassigned maintenance tickets')
                ->descriptionIcon('heroicon-m-wrench-screwdriver')
                ->color($openMaintenance > 0 ? 'warning' : 'success'),
        ];
    }

    public static function canView(): bool
    {
        return in_array(Filament::auth()->user()?->role, ['admin', 'fmd', 'finance', 'hr', 'worker']);
    }
}
