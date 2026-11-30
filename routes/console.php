<?php

use App\Services\BackupService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('kos:backup-terjadwal', function (BackupService $backup) {
    try {
        $backup->runScheduled();
    } catch (Throwable $error) {
        report($error);
        DB::table('backup_logs')->insert(['filename'=>'Cadangan terjadwal','size'=>0,'status'=>'Gagal','created_at'=>now()]);
        $this->error('Pencadangan gagal. Periksa log aplikasi.');
        return 1;
    }
    return 0;
})->purpose('Membuat cadangan sesuai jadwal dalam zona Asia/Jakarta');

Schedule::command('kos:backup-terjadwal')->everyMinute()->withoutOverlapping(60);
Schedule::command('kos:tagihan')->dailyAt('00:05')->timezone('Asia/Jakarta')->withoutOverlapping();
