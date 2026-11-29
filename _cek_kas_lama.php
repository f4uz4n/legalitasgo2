<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$log = DB::table('activity_logs')
    ->where('description', 'like', '%kas%')
    ->orWhere('description', 'like', '%angsur%')
    ->orWhere('description', 'like', '%pengangsur%')
    ->orWhere('description', 'like', '%warga%')
    ->orderByDesc('id')
    ->limit(80)
    ->get(['id', 'description', 'method', 'url', 'created_at']);

foreach ($log as $baris) {
    if (!str_contains($baris->description, 'Membuka') && !str_contains($baris->description, 'Melihat')) {
        echo $baris->id . ' | ' . $baris->created_at . ' | ' . $baris->method . ' | ' . $baris->description . ' | ' . $baris->url . PHP_EOL;
    }
}
