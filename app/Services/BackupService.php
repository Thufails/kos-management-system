<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Throwable;

class BackupService
{
    private const EXCLUDED = [
        'migrations',
        'sessions',
        'password_reset_tokens',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'personal_access_tokens',
    ];

    private function schema(): array
    {
        $schema = [];
        foreach (DB::getSchemaBuilder()->getTableListing() as $table) {
            if (in_array($table, self::EXCLUDED, true)) {
                continue;
            }
            if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/D', $table)) {
                throw new RuntimeException(
                    'Nama tabel tidak dapat diverifikasi.',
                );
            }
            $schema[$table] = DB::getSchemaBuilder()->getColumnListing($table);
        }
        ksort($schema);
        return $schema;
    }

    public function directory(): string
    {
        $path = config('kosbackup.directory');
        File::ensureDirectoryExists($path, 0700, true);
        return realpath($path) ?:
            throw new RuntimeException(
                'Direktori cadangan tidak dapat diakses.',
            );
    }

    public function path(string $filename): string
    {
        if (
            !preg_match(
                '/^kos-[0-9]{8}-[0-9]{6}-[a-f0-9]{16}\.kosbackup$/D',
                $filename,
            )
        ) {
            throw new RuntimeException('Nama file cadangan tidak valid.');
        }
        return $this->directory() . DIRECTORY_SEPARATOR . $filename;
    }

    public function audit(?int $actor, string $description): void
    {
        DB::table('activity_logs')->insert([
            'user_id' => $actor,
            'description' => $description,
            'created_at' => now(),
        ]);
    }

    public function make(?int $actor, string $reason): string
    {
        $filename =
            'kos-' .
            now('Asia/Jakarta')->format('Ymd-His') .
            '-' .
            bin2hex(random_bytes(8)) .
            '.kosbackup';
        try {
            $path = $this->path($filename);
            // One read transaction produces a consistent snapshot of all related tables.
            $body = DB::transaction(function () {
                $schema = $this->schema();
                $tables = [];
                foreach ($schema as $name => $columns) {
                    $tables[$name] = DB::table($name)
                        ->get()
                        ->map(fn($row) => (array) $row)
                        ->all();
                }
                return [
                    'format' => 'kos-laravel-v1',
                    'timestamp' => now()->toIso8601String(),
                    'columns' => $schema,
                    'data' => $tables,
                ];
            });
            $encoded = Crypt::encryptString(
                base64_encode(
                    gzencode(json_encode($body, JSON_THROW_ON_ERROR), 6),
                ),
            );
            if (strlen($encoded) > config('kosbackup.max_bytes')) {
                throw new RuntimeException(
                    'Ukuran arsip melebihi batas pemulihan.',
                );
            }
            $temporary = tempnam($this->directory(), '.pending-');
            try {
                if (
                    !$temporary ||
                    file_put_contents($temporary, $encoded, LOCK_EX) !==
                        strlen($encoded) ||
                    !chmod($temporary, 0600) ||
                    !rename($temporary, $path)
                ) {
                    throw new RuntimeException('Gagal menyimpan arsip.');
                }
            } finally {
                if ($temporary && is_file($temporary)) {
                    unlink($temporary);
                }
            }
            DB::table('backup_logs')->insert([
                'filename' => $filename,
                'size' => strlen($encoded),
                'status' => 'Berhasil',
                'created_at' => now(),
            ]);
            $this->audit(
                $actor,
                'Membuat cadangan ' . $reason . ' · ' . $filename,
            );
            return $filename;
        } catch (Throwable $e) {
            DB::table('backup_logs')->insert([
                'filename' => $filename,
                'size' => 0,
                'status' => 'Gagal',
                'created_at' => now(),
            ]);
            report($e);
            throw $e;
        }
    }

    public function restore(string $encoded, int $actor, string $email): void
    {
        if (strlen($encoded) > config('kosbackup.max_bytes')) {
            throw new RuntimeException('Ukuran arsip terlalu besar.');
        }
        $packed = base64_decode(Crypt::decryptString($encoded), true);
        $raw = is_string($packed)
            ? gzdecode($packed, config('kosbackup.max_bytes') * 4)
            : false;
        $document =
            $raw === false
                ? null
                : json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $schema = $this->schema();
        if (
            ($document['format'] ?? '') !== 'kos-laravel-v1' ||
            ($document['columns'] ?? null) !== $schema ||
            array_keys($document['data'] ?? []) !== array_keys($schema)
        ) {
            throw new RuntimeException(
                'Struktur cadangan tidak cocok dengan versi aplikasi.',
            );
        }
        $tables = $document['data'];
        foreach ($tables as $table => $rows) {
            if (!is_array($rows) || !array_is_list($rows)) {
                throw new RuntimeException('Isi tabel tidak valid.');
            }
            foreach ($rows as $row) {
                if (
                    !is_array($row) ||
                    array_diff($schema[$table], array_keys($row)) ||
                    array_diff(array_keys($row), $schema[$table])
                ) {
                    throw new RuntimeException('Kolom cadangan tidak lengkap.');
                }
            }
        }
        $restoredAdmin = collect($tables['users'])->first(
            fn($u) => (int) $u['id'] === $actor &&
                $u['email'] === $email &&
                $u['role'] === 'Super Admin' &&
                $u['active'],
        );
        if (!$restoredAdmin) {
            throw new RuntimeException(
                'Akun Super Admin yang memulihkan harus aktif di dalam cadangan.',
            );
        }
        DB::transaction(function () use ($actor, $tables, $email) {
            // Acquire a write lock before taking the mandatory pre-restore snapshot.
            DB::update('UPDATE users SET active=active WHERE id=?', [$actor]);
            $current = DB::table('users')
                ->where([
                    'id' => $actor,
                    'email' => $email,
                    'role' => 'Super Admin',
                    'active' => 1,
                ])
                ->first();
            if (!$current) {
                throw new RuntimeException('Akses pemulihan ditolak.');
            }
            $this->make($actor, 'sebelum pemulihan');
            // The backup catalogue describes files on this server; keep their download history.
            $records = array_diff_key($tables, ['backup_logs' => true]);
            foreach (array_reverse(array_keys($records)) as $table) {
                DB::table($table)->delete();
            }
            foreach ($records as $table => $rows) {
                foreach ($rows as $row) {
                    // Generated columns are calculated by the database and cannot be inserted directly.
                    foreach ($schema[$table] as $column) {
                        $definition = collect(
                            DB::getSchemaBuilder()->getColumns($table),
                        )->firstWhere('name', $column);
                        if (($definition['generation'] ?? null) !== null) {
                            unset($row[$column]);
                        }
                    }
                    DB::table($table)->insert($row);
                }
            }
            foreach ($records as $table => $_rows) {
                foreach (
                    DB::getSchemaBuilder()->getForeignKeys($table)
                    as $foreignKey
                ) {
                    $columns = $foreignKey['columns'] ?? [];
                    $foreignTable = $foreignKey['foreign_table'] ?? null;
                    $foreignColumns = $foreignKey['foreign_columns'] ?? [];
                    if (
                        !$foreignTable ||
                        count($columns) !== count($foreignColumns)
                    ) {
                        continue;
                    }
                    $query = DB::table($table . ' as child');
                    $query->where(function ($invalid) use (
                        $columns,
                        $foreignTable,
                        $foreignColumns,
                    ) {
                        foreach ($columns as $index => $column) {
                            $invalid->orWhere(function ($part) use (
                                $columns,
                                $foreignTable,
                                $foreignColumns,
                                $index,
                                $column,
                            ) {
                                $part
                                    ->whereNotNull('child.' . $column)
                                    ->whereNotExists(function ($subquery) use (
                                        $columns,
                                        $foreignTable,
                                        $foreignColumns,
                                    ) {
                                        $subquery
                                            ->selectRaw('1')
                                            ->from(
                                                $foreignTable . ' as parent',
                                            );
                                        foreach (
                                            $columns
                                            as $pairIndex => $pairColumn
                                        ) {
                                            $subquery->whereColumn(
                                                'parent.' .
                                                    $foreignColumns[$pairIndex],
                                                'child.' . $pairColumn,
                                            );
                                        }
                                    });
                            });
                        }
                    });
                    if ($query->exists()) {
                        throw new RuntimeException('Relasi data tidak valid.');
                    }
                }
            }
            if (DB::getSchemaBuilder()->hasTable('sessions')) {
                DB::table('sessions')->delete();
            }
            if (DB::getSchemaBuilder()->hasTable('password_reset_tokens')) {
                DB::table('password_reset_tokens')->delete();
            }
            if (DB::getSchemaBuilder()->hasColumn('users', 'remember_token')) {
                DB::table('users')->update(['remember_token' => null]);
            }
            $this->audit($actor, 'Memulihkan database dari arsip terenkripsi');
        });
    }
}
