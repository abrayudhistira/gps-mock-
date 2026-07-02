<?php

namespace App\Filament\Resources\AttendanceResource\Pages;

use App\Filament\Resources\AttendanceResource;
use App\Models\Attendance;
use Filament\Resources\Pages\CreateRecord;

class CreateAttendance extends CreateRecord
{
    protected static string $resource = AttendanceResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Set user_id ke current user jika pegawai
        if (auth()->user()->hasRole('pegawai') && !auth()->user()->hasRole('admin')) {
            $data['user_id'] = auth()->id();
        }

        return $data;
    }

    protected function beforeCreate(): void
    {
        // Validasi clock_out
        $data = $this->form->getState();
        
        if (!empty($data['clock_out'])) {
            $clockOutTime = strtotime($data['clock_out']);
            $fivePM = strtotime('17:00:00');
            
            if ($clockOutTime < $fivePM) {
                throw new \Illuminate\Validation\ValidationException(
                    \Illuminate\Support\Facades\Validator::make(
                        ['clock_out' => $data['clock_out']],
                        ['clock_out' => 'required'],
                        ['clock_out' => 'Waktu pulang tidak boleh sebelum 17:00 WIB.']
                    )
                );
            }
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // Kalkulasi status berdasarkan clock_in
        if (!empty($data['clock_in'])) {
            $clockInTime = strtotime($data['clock_in']);
            $eightAM = strtotime('08:00:00');
            $data['status'] = $clockInTime > $eightAM ? 'late' : 'present';
        }

        return $data;
    }
}

