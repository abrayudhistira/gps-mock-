<?php

namespace App\Policies;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendancePolicy
{
    use HandlesAuthorization;

    public function viewAny(User $user): bool
    {
        return $user->hasRole('admin') || $user->hasRole('pegawai');
    }

    public function view(User $user, Attendance $attendance): bool
    {
        return $user->hasRole('admin') || ($user->hasRole('pegawai') && $attendance->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('pegawai') && !$user->hasRole('admin');
    }

    public function update(User $user, Attendance $attendance): bool
    {
        return $user->hasRole('admin');
    }

    public function delete(User $user, Attendance $attendance): bool
    {
        return $user->hasRole('admin');
    }
}