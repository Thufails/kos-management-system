<?php
// php tests/integration/backup.php after composer install
use App\Services\BackupService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$dir = sys_get_temp_dir() . '/kos-backup-test-' . bin2hex(random_bytes(6));
config([
    'database.default' => 'sqlite',
    'database.connections.sqlite.database' => ':memory:',
    'kosbackup.directory' => $dir,
    'app.key' => 'base64:' . base64_encode(random_bytes(32)),
]);
DB::purge('sqlite');
$check = function (bool $valid, string $message) {
    if (!$valid) {
        throw new RuntimeException($message);
    }
};
try {
    Artisan::call('migrate', ['--force' => true]);
    $admin = DB::table('users')->insertGetId([
        'name' => 'Admin Uji',
        'email' => 'admin@example.test',
        'password' => password_hash('testing', PASSWORD_DEFAULT),
        'role' => 'Super Admin',
        'active' => 1,
    ]);
    $backup = app(BackupService::class);
    $filename = $backup->make($admin, 'uji');
    $bytes = file_get_contents($backup->path($filename));
    $check(
        !str_contains($bytes, 'admin@example.test'),
        'Arsip seharusnya terenkripsi.',
    );
    $oldRate = DB::table('rooms')->where('number', '01')->value('rate');
    DB::table('rooms')
        ->where('number', '01')
        ->update(['rate' => 123456]);
    $backup->restore($bytes, $admin, 'admin@example.test');
    $check(
        DB::table('rooms')->where('number', '01')->value('rate') === $oldRate,
        'Nilai kamar tidak pulih.',
    );
    $check(
        DB::table('backup_logs')->where('status', 'Berhasil')->count() === 2,
        'Tidak ada cadangan sebelum pemulihan.',
    );
    $check(
        DB::table('activity_logs')
            ->where('description', 'like', 'Memulihkan%')
            ->exists(),
        'Log pemulihan tidak tercatat.',
    );
    $invalid = base64_encode('rusak');
    foreach (
        [
            [$invalid, $admin, 'admin@example.test'],
            [$bytes, $admin, 'oranglain@example.test'],
        ]
        as $attempt
    ) {
        $failed = false;
        try {
            $backup->restore(...$attempt);
        } catch (Throwable $error) {
            $failed = true;
        }
        $check($failed, 'Pemulihan tidak sah berhasil.');
    }
    echo "Backup manual, restore, backup sebelum restore, dan penolakan arsip: OK\n";
} finally {
    File::deleteDirectory($dir);
}
