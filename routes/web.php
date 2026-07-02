<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AttendanceController;
use Illuminate\Support\Facades\Route;

// Guest Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

// Protected Routes (Harus Login)
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Grouping Khusus Role: PEGAWAI
    Route::middleware('role:pegawai')->group(function () {
        Route::get('/pegawai/dashboard', [AttendanceController::class, 'index'])->name('pegawai.dashboard');
        Route::post('/pegawai/attendance', [AttendanceController::class, 'store'])->name('pegawai.attendance');
    });

    // Grouping Khusus Role: ADMIN (Placeholder untuk pengembangan selanjutnya)
    // Grouping Khusus Role: ADMIN
    Route::middleware('role:admin')->group(function () {
        Route::get('/admin/dashboard', [AttendanceController::class, 'adminIndex'])->name('admin.dashboard');
        Route::delete('/admin/attendance/{id}', [AttendanceController::class, 'destroyAttendance'])->name('admin.attendance.destroy');

        // CRUD Pegawai Routes
        Route::get('/admin/pegawai', [AttendanceController::class, 'pegawaiIndex'])->name('admin.pegawai.index');
        Route::post('/admin/pegawai', [AttendanceController::class, 'pegawaiStore'])->name('admin.pegawai.store');
        Route::put('/admin/pegawai/{id}', [AttendanceController::class, 'pegawaiUpdate'])->name('admin.pegawai.update');
        Route::delete('/admin/pegawai/{id}', [AttendanceController::class, 'pegawaiDestroy'])->name('admin.pegawai.destroy');
        
        // Impersonate Routes
        Route::get('/admin/pegawai/{id}/impersonate', [\App\Http\Controllers\AuthController::class, 'impersonate'])->name('admin.pegawai.impersonate');
    });
});

Route::get('/impersonate/leave', [\App\Http\Controllers\AuthController::class, 'leaveImpersonate'])->name('impersonate.leave')->middleware('auth');