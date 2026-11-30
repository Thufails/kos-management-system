<?php

use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/kamar', [RoomController::class, 'index']);
    Route::get('/penghuni', [TenantController::class, 'index']);
    Route::middleware('role:Super Admin,Pengelola')->group(function () {
        Route::get('/kamar/tambah', [RoomController::class, 'form']);
        Route::post('/kamar', [RoomController::class, 'store']);
        Route::get('/kamar/{id}/edit', [
            RoomController::class,
            'form',
        ])->whereNumber('id');
        Route::put('/kamar/{id}', [
            RoomController::class,
            'update',
        ])->whereNumber('id');
        Route::get('/penghuni/tambah', [TenantController::class, 'form']);
        Route::post('/penghuni', [TenantController::class, 'store']);
        Route::get('/penghuni/{id}/edit', [
            TenantController::class,
            'form',
        ])->whereNumber('id');
        Route::put('/penghuni/{id}', [
            TenantController::class,
            'update',
        ])->whereNumber('id');
        Route::post('/penghuni/{id}/pindah', [
            TenantController::class,
            'move',
        ])->whereNumber('id');
        Route::post('/penghuni/{id}/keluar', [
            TenantController::class,
            'leave',
        ])->whereNumber('id');
    });
    Route::get('/kamar/{id}', [RoomController::class, 'show'])->whereNumber(
        'id',
    );
    Route::get('/penghuni/{id}', [
        TenantController::class,
        'show',
    ])->whereNumber('id');
});
