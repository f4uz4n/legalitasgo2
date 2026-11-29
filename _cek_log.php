<?php

use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$log = DB::table('activity_logs')->orderByDesc('id')->limit(30)->get();
echo json_encode($log, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
