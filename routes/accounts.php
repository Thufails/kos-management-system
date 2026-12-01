<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\TeamController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')
    ->controller(AccountController::class)
    ->group(function () {
        Route::get('/login', 'loginForm')->name('login');
        Route::post('/login', 'login')->middleware('throttle:8,1,login');
        Route::get('/daftar', 'registerForm')->name('register');
        Route::post('/daftar', 'register')->middleware('throttle:5,10,daftar')->name('register.store');
        Route::get('/lupa-kata-sandi', 'forgotForm')->name('password.request');
        Route::post('/lupa-kata-sandi', 'forgot')
            ->middleware('throttle:4,5,lupa-kata-sandi')
            ->name('password.email');
        Route::get('/atur-kata-sandi/{token}', 'resetForm')->name(
            'password.reset',
        );
        Route::post('/atur-kata-sandi', 'reset')
            ->middleware('throttle:6,5,atur-kata-sandi')
            ->name('password.update');
        Route::get('/undangan/{token}', 'inviteForm')->name('invite.accept');
        Route::post('/undangan/{token}', 'accept')->middleware(
            'throttle:8,5,undangantoken',
        );
    });
Route::get('/verifikasi/{id}/{hash}', [AccountController::class, 'verify'])
    ->middleware(['signed', 'throttle:10,1,verify-view'])
    ->name('accounts.verify');
Route::post('/verifikasi/{id}/{hash}', [
    AccountController::class,
    'confirmEmail',
])->middleware(['signed', 'throttle:8,5,verifikasiidhash']);
Route::middleware(['auth', 'role'])->group(function () {
    Route::post('/logout', [AccountController::class, 'logout']);
    Route::get('/profil', [AccountController::class, 'profile']);
    Route::post('/profil', [AccountController::class, 'updateProfile']);
    Route::post('/profil/kata-sandi', [
        AccountController::class,
        'changePassword',
    ])->middleware('throttle:8,5,profilkata-sandi');
    Route::middleware('role:Super Admin')
        ->controller(TeamController::class)
        ->group(function () {
            Route::get('/pengguna', 'index');
            Route::post('/pengguna/undang', 'invite')->middleware(
                'throttle:12,1,penggunaundang',
            );
            Route::post('/pengguna/{user}', 'update')->whereNumber('user');
        });
});
