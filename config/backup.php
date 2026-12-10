<?php

return [
    'root' => env('DIS_BACKUP_ROOT'),
    'key_file' => env('DIS_BACKUP_KEY_FILE'),
    'redaction_source' => env('DIS_REDACTION_SOURCE'),
    'retention_days' => (int) env('DIS_BACKUP_RETENTION_DAYS', 30),
    'at' => env('DIS_BACKUP_AT', '02:00'),
    'pg_dump_binary' => env('DIS_BACKUP_PG_DUMP', 'pg_dump'),
    'pg_restore_binary' => env('DIS_BACKUP_PG_RESTORE', 'pg_restore'),
    'pg_psql_binary' => env('DIS_BACKUP_PG_PSQL', 'psql'),
    'storage_root' => storage_path('app'),
    'restore' => [
        'host' => env('DIS_RESTORE_DB_HOST'),
        'port' => env('DIS_RESTORE_DB_PORT', 5432),
        'database' => env('DIS_RESTORE_DB_DATABASE'),
        'username' => env('DIS_RESTORE_DB_USERNAME'),
        'password' => env('DIS_RESTORE_DB_PASSWORD'),
        'sslmode' => env('DIS_RESTORE_DB_SSLMODE', 'prefer'),
    ],
];
