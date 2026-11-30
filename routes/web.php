<?php

use App\Http\Controllers\{
    BackupController,
    OperationsController,
    ReportController,
};
use Illuminate\Support\Facades\Route;

require __DIR__ . '/accounts.php';

Route::middleware(['auth', 'role'])->group(function () {
    Route::get('/', [OperationsController::class, 'dashboard'])->name(
        'dashboard',
    );
    Route::redirect('/dashboard', '/');
    require __DIR__ . '/occupancy.php';
    require __DIR__ . '/billing.php';
    Route::get('/laporan', [ReportController::class, 'index'])->middleware(
        'role:Super Admin,Pengelola',
    );
    Route::get('/laporan/export', [
        ReportController::class,
        'export',
    ])->middleware('role:Super Admin,Pengelola');
    Route::middleware('role:Super Admin,Pengelola')->group(function () {
        Route::get('/pengaturan', [OperationsController::class, 'settings']);
        Route::post('/pengaturan', [OperationsController::class, 'update']);
        Route::get('/backup', [BackupController::class, 'index']);
        Route::post('/backup', [BackupController::class, 'store']);
        Route::get('/backup/{id}/unduh', [
            BackupController::class,
            'download',
        ])->whereNumber('id');
        Route::post('/backup/pulihkan', [BackupController::class, 'restore']);
    });
    Route::get('/aktivitas', [
        OperationsController::class,
        'activity',
    ])->middleware('role:Super Admin');
});
