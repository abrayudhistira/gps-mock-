<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Lab404\Impersonate\Models\Impersonate;

class User extends Authenticatable
{
    use HasFactory, Notifiable, Impersonate;

    protected $fillable = [
        'nomor_pegawai',
        'name',
        'jabatan',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Relasi ke tabel Role (Many-to-Many)
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    // Relasi ke tabel Attendance (One-to-Many)
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    // Helper Method untuk memeriksa role user
    public function hasRole(string $roleName): bool
    {
        return $this->roles()->where('name', $roleName)->exists();
    }

    // Hanya admin yang boleh melakukan impersonate,
    // dan hanya pegawai yang boleh diimpersonate.
    public function canImpersonate(): bool
    {
        return $this->hasRole('admin');
    }

    public function canBeImpersonated(): bool
    {
        return $this->hasRole('pegawai');
    }
}