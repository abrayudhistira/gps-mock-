<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/admin'); // Redirect ke Panel Admin secara default
});

// Middleware auth bawaan Laravel akan mengarahkan user yang belum login ke route dengan nama 'login'
Route::get('/login', function () {
    return redirect(route('filament.admin.auth.login'));
})->name('login');