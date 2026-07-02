<?php

namespace App\Filament\Widgets;

use App\Models\Attendance;
use Carbon\Carbon;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class AttendanceStats extends BaseWidget
{
    protected function getStats(): array
    {
        $today = Carbon::today()->toDateString();
        
        $totalPresent = Attendance::where('date', $today)->where('status', 'present')->count();
        $totalLate = Attendance::where('date', $today)->where('status', 'late')->count();
        $totalAttendance = $totalPresent + $totalLate;

        return [
            Stat::make('Total Kehadiran Hari Ini', $totalAttendance)
                ->description('Jumlah total pegawai absen masuk hari ini')
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
                
            Stat::make('Tepat Waktu', $totalPresent)
                ->description('Absen sebelum jam 08:00')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
                
            Stat::make('Terlambat', $totalLate)
                ->description('Absen setelah jam 08:00')
                ->descriptionIcon('heroicon-m-x-circle')
                ->color('danger'),
        ];
    }
}
