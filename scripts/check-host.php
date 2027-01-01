<?php

use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli') exit(1);
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (!$app->environment('production') || config('app.debug') || !config('app.key') ||
    config('app.url') !== 'https://siapcpns.tcinovasi.com' || config('database.default') !== 'mysql' ||
    !config('session.secure')) {
    fwrite(STDERR,"Periksa .env produksi, APP_KEY, APP_URL, APP_DEBUG, SESSION_SECURE_COOKIE dan DB_CONNECTION.\n");
    exit(1);
}
try {
    DB::select('SELECT RANK() OVER (ORDER BY n) FROM (SELECT 1 AS n) AS probe');
    if (($argv[1] ?? '') === 'admin') {
        exit(DB::table('users')->where('is_admin',true)->exists() ? 0 : 1);
    }
} catch (Throwable) {
    fwrite(STDERR,"Koneksi atau kueri gagal. Gunakan MySQL 8+ atau MariaDB 10.2+ dan periksa hak akses.\n");
    exit(1);
}
