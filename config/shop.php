<?php

return [
    // Defaults for values the owner can change from the Settings screen.
    'defaults' => [
        'shop_name' => 'محل الفيب',
        'label_width_mm' => 50,
        'label_height_mm' => 30,
    ],

    // Physical limits of the Honeywell PC42d (prints up to 10 cm wide).
    'label_limits' => [
        'width_mm' => [20, 100],
        'height_mm' => [10, 300],
    ],

    'backup' => [
        // Where nightly backups are written. Keep a SECOND copy off the laptop (BACKUP_COPY_PATH).
        'path' => env('BACKUP_PATH', storage_path('app/backups')),
        'copy_path' => env('BACKUP_COPY_PATH'),
        // Passphrase used to encrypt backups. Keep it somewhere other than the laptop too.
        'key' => env('BACKUP_KEY'),
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 30),
        'warn_after_hours' => 36,
        // Tables that are not part of a backup (rebuilt or machine-local).
        'exclude' => [
            'migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches',
            'failed_jobs', 'backup_runs',
        ],
    ],
];
