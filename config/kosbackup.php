<?php

return [
    'directory' => env('KOS_BACKUP_PATH', storage_path('app/private/backups')),
    'max_bytes' => 64 * 1024 * 1024,
];
