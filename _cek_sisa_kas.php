<?php

use App\Models\Angsuran;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\Penghuni;
use Illuminate\Support\Facades\DB;

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$kas = KasMasuk::query()->orderBy('id')->get(['id', 'penghuni_id', 'angsuran_id', 'tanggal', 'jumlah', 'keterangan', 'tampil_publik']);
$keluar = KasKeluar::query()->get(['id', 'tanggal', 'jumlah', 'keterangan', 'tampil_publik']);
$bayar = Angsuran::query()->where('jumlah_bayar', '>', 0)->get(['id', 'penghuni_id', 'angsuran_ke', 'jumlah_bayar', 'tanggal_bayar']);

echo json_encode([
    'penghuni' => Penghuni::count(),
    'kas_masuk_n' => $kas->count(),
    'kas_masuk_sum' => (float) $kas->sum('jumlah'),
    'kas_masuk' => $kas->map(fn ($r) => [
        'id' => $r->id,
        'penghuni_id' => $r->penghuni_id,
        'angsuran_id' => $r->angsuran_id,
        'tanggal' => optional($r->tanggal)->format('Y-m-d'),
        'jumlah' => (float) $r->jumlah,
        'tampil_publik' => (bool) $r->tampil_publik,
        'keterangan' => $r->keterangan,
        'penghuni_ada' => $r->penghuni_id ? Penghuni::where('id', $r->penghuni_id)->exists() : false,
        'angsuran_ada' => $r->angsuran_id ? Angsuran::where('id', $r->angsuran_id)->exists() : false,
    ]),
    'kas_keluar_n' => $keluar->count(),
    'kas_keluar_sum' => (float) $keluar->sum('jumlah'),
    'kas_keluar' => $keluar,
    'angsuran_bayar_n' => $bayar->count(),
    'angsuran_bayar_sum' => (float) $bayar->sum('jumlah_bayar'),
    'angsuran_bayar' => $bayar,
    'orphan_angsuran' => DB::table('angsuran')->whereNotIn('penghuni_id', Penghuni::query()->select('id'))->count(),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), PHP_EOL;
