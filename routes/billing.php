<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\KosBillingController as Billing;

Route::middleware('auth')->group(function () {
    Route::get('/tagihan', [Billing::class, 'index']);
    Route::get('/pembayaran', [Billing::class, 'index']);
    Route::get('/tagihan/{invoice}', [Billing::class, 'show'])->whereNumber(
        'invoice',
    );
    Route::get('/bukti/{payment}', [Billing::class, 'receipt'])->whereNumber(
        'payment',
    );
    Route::middleware('role:Super Admin,Pengelola')->group(function () {
        Route::post('/tagihan/terbitkan', [Billing::class, 'generate']);
        Route::post('/tagihan/{invoice}/bayar', [Billing::class, 'pay']);
        Route::post('/tagihan/{invoice}/pembayaran/{payment}/koreksi', [
            Billing::class,
            'revise',
        ]);
        Route::post('/tagihan/{invoice}/pembayaran/{payment}/batalkan', [
            Billing::class,
            'reverse',
        ]);
    });
    Route::post('/tagihan/{invoice}/jatuh-tempo', [
        Billing::class,
        'due',
    ])->middleware('role:Super Admin');
});
