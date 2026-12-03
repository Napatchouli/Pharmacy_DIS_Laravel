<?php

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Admin\Users;
use App\Http\Middleware\EnsureAccountSession;
use App\Http\Middleware\RequireAdmin;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(Auth::check() ? 'dashboard' : 'login'));
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::get('/register', Register::class)->middleware('guest')->name('register');

Route::middleware(['auth', EnsureAccountSession::class])->group(function (): void {
    Route::get('/password/change', ChangePassword::class)->name('password.change');
    Route::get('/dashboard', function () {
        if (Auth::user()->must_change_password) {
            return redirect()->route('password.change');
        }

        return view('dashboard');
    })->name('dashboard');
    Route::get('/admin/users', Users::class)->middleware(RequireAdmin::class)->name('admin.users');
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
