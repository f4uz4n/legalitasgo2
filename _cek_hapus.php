<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$log = DB::table('activity_logs')
    ->where(function ($q) {
        $q->where('method', 'DELETE')
            ->orWhere('description', 'like', '%Hapus%')
            ->orWhere('description', 'like', '%hapus%')
            ->orWhere('description', 'like', '%Menghapus%');
    })
    ->orderByDesc('id')
    ->limit(40)
    ->get(['id', 'action', 'module', 'description', 'method', 'url', 'created_at']);

echo json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
echo 'now=' . now() . PHP_EOL;
