<?php

namespace App\Filament\Pegawai\Widgets;

use App\Models\Attendance;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Widgets\Widget;
use Illuminate\Support\Facades\Auth;

class ClockInOutWidget extends Widget
{
    protected static string $view = 'filament.pegawai.widgets.clock-in-out-widget';
    protected int | string | array $columnSpan = 'full';

    public $lat = null;
    public $lng = null;

    public function setLocation($lat, $lng): void
    {
        $this->lat = $lat;
        $this->lng = $lng;
    }

    public function clockIn(): void
    {
        if (!$this->lat || !$this->lng) {
            Notification::make()->title('Lokasi belum dikunci!')->danger()->send();
            return;
        }

        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        if (Attendance::where('user_id', $user->id)->where('date', $today)->exists()) {
            Notification::make()->title('Anda sudah absen masuk hari ini')->danger()->send();
            return;
        }

        $status = $now->format('H:i') > '08:00' ? 'late' : 'present';

        Attendance::create([
            'user_id' => $user->id,
            'date' => $today,
            'clock_in' => $now->toTimeString(),
            'latitude_in' => $this->lat,
            'longitude_in' => $this->lng,
            'status' => $status,
        ]);

        Notification::make()->title('Berhasil Absen Masuk')->success()->send();
    }

    public function clockOut(): void
    {
        if (!$this->lat || !$this->lng) {
            Notification::make()->title('Lokasi belum dikunci!')->danger()->send();
            return;
        }

        $user = Auth::user();
        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        $attendance = Attendance::where('user_id', $user->id)->where('date', $today)->first();

        if (!$attendance) {
            Notification::make()->title('Belum absen masuk')->danger()->send();
            return;
        }

        if ($attendance->clock_out) {
            Notification::make()->title('Sudah absen keluar')->danger()->send();
            return;
        }

        if ($now->format('H:i') < '17:00') {
            Notification::make()->title('Belum waktunya pulang (17:00)')->danger()->send();
            return;
        }

        $attendance->update([
            'clock_out' => $now->toTimeString(),
            'latitude_out' => $this->lat,
            'longitude_out' => $this->lng,
        ]);

        Notification::make()->title('Berhasil Absen Keluar')->success()->send();
    }
}
