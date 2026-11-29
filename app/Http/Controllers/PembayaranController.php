<?php

namespace App\Http\Controllers;

use App\Models\Angsuran;
use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\KategoriKas;
use App\Models\PengambilanKwitansi;
use App\Models\Penghuni;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PembayaranController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = Angsuran::with(['penghuni.perumahan', 'kasMasuk']);

        if ($user && $user->isWarga()) {
            $penghuniId = $user->penghuni?->id ?? 0;
            $query->where('penghuni_id', $penghuniId);
        }

        // Base query untuk statistik ringkasan
        $baseStats = Angsuran::query();
        if ($user && $user->isWarga()) {
            $baseStats->where('penghuni_id', $user->penghuni?->id ?? 0);
        }

        $now = Carbon::now();
        $today = Carbon::today();

        // Daftar bulan yang tersedia di database untuk dropdown
        $availableMonths = Angsuran::selectRaw("DATE_FORMAT(tanggal_jatuh_tempo, '%Y-%m') as ym")
            ->distinct()
            ->orderBy('ym', 'desc')
            ->pluck('ym');

        // Parameter filter tanggal & bulan
        $isAll = $request->get('periode') === 'all';
        $selectedBulan = $request->get('bulan');
        $tanggalDari = $request->get('tanggal_dari');
        $tanggalSampai = $request->get('tanggal_sampai');

        // DEFAULT: jika tidak memilih 'all', dan tidak mengisi range tanggal serta bulan,
        // maka otomatis defaultkan ke bulan aktif saat ini (now: YYYY-MM)
        if (!$isAll && empty($tanggalDari) && empty($tanggalSampai) && empty($selectedBulan)) {
            $selectedBulan = $now->format('Y-m');
        }

        // Terapkan filter range tanggal jika diisi
        if (!empty($tanggalDari) && !empty($tanggalSampai)) {
            $query->whereBetween('tanggal_jatuh_tempo', [$tanggalDari, $tanggalSampai]);
        } elseif (!empty($tanggalDari)) {
            $query->whereDate('tanggal_jatuh_tempo', '>=', $tanggalDari);
        } elseif (!empty($tanggalSampai)) {
            $query->whereDate('tanggal_jatuh_tempo', '<=', $tanggalSampai);
        } elseif (!empty($selectedBulan)) {
            // Terapkan filter per bulan (YYYY-MM)
            $parts = explode('-', $selectedBulan);
            if (count($parts) === 2) {
                $query->whereYear('tanggal_jatuh_tempo', $parts[0])
                      ->whereMonth('tanggal_jatuh_tempo', $parts[1]);
            }
        }

        $piutang = Penghuni::query();
        if ($user && $user->isWarga()) {
            $piutang->where('id', $user->penghuni?->id ?? 0);
        }
        $totalSisa = (float) $piutang->sum('sisa_angsuran');
        $totalTerbayar = (float) (clone $baseStats)->sum('jumlah_bayar');

        $stats = [
            'total_tagihan' => $totalSisa + $totalTerbayar,
            'total_terbayar' => $totalTerbayar,
            'total_sisa' => $totalSisa,
            'count_total' => (clone $baseStats)->count(),
            'count_lunas' => (clone $baseStats)->where('status', 'lunas')->count(),
            'count_belum_bayar' => (clone $baseStats)->where('status', 'belum_bayar')->count(),
            'count_terlambat' => (clone $baseStats)->where('status', 'belum_bayar')->where('tanggal_jatuh_tempo', '<', $today)->count(),
            'count_bulan_ini' => (clone $baseStats)
                ->where('status', 'belum_bayar')
                ->whereMonth('tanggal_jatuh_tempo', $now->month)
                ->whereYear('tanggal_jatuh_tempo', $now->year)
                ->count(),
            'tagihan_bulan_ini' => (clone $baseStats)
                ->whereMonth('tanggal_jatuh_tempo', $now->month)
                ->whereYear('tanggal_jatuh_tempo', $now->year)
                ->sum('jumlah_angsuran'),
        ];

        // Filter status / periode cepat
        if ($request->filled('status')) {
            if ($request->status === 'terlambat') {
                $query->where('status', 'belum_bayar')->where('tanggal_jatuh_tempo', '<', $today);
            } elseif ($request->status === 'bulan_ini') {
                $query->where('status', 'belum_bayar')
                      ->whereMonth('tanggal_jatuh_tempo', $now->month)
                      ->whereYear('tanggal_jatuh_tempo', $now->year);
            } else {
                $query->where('status', $request->status);
            }
        }

        if ($request->filled('nama')) {
            $nama = $request->nama;
            $query->whereHas('penghuni', function ($q) use ($nama) {
                $q->where('nama_lengkap', 'like', '%' . $nama . '%')
                  ->orWhere('nik', 'like', '%' . $nama . '%');
            });
        }

        if ($request->filled('rumah')) {
            $rumah = $request->rumah;
            $query->whereHas('penghuni', function ($q) use ($rumah) {
                $q->where('blok_kavling', 'like', '%' . $rumah . '%');
            });
        }

        if ($request->filled('search')) {
            $kata = $request->search;
            $query->whereHas('penghuni', function ($q) use ($kata) {
                $q->where('nama_lengkap', 'like', '%' . $kata . '%')
                  ->orWhere('blok_kavling', 'like', '%' . $kata . '%')
                  ->orWhere('nik', 'like', '%' . $kata . '%');
            });
        }

        // Sorting: DEFAULTKAN urutkan berdasarkan data record terbaru (id desc)
        $sort = $request->get('sort', 'terbaru');
        if ($sort === 'terbaru' || $sort === 'created_desc') {
            $query->orderBy('id', 'desc');
        } elseif ($sort === 'terlama' || $sort === 'created_asc') {
            $query->orderBy('id', 'asc');
        } elseif ($sort === 'tempo_asc') {
            $query->orderBy('tanggal_jatuh_tempo', 'asc');
        } elseif ($sort === 'tempo_desc') {
            $query->orderBy('tanggal_jatuh_tempo', 'desc');
        } elseif ($sort === 'ke_asc') {
            $query->orderBy('angsuran_ke', 'asc');
        } elseif ($sort === 'ke_desc') {
            $query->orderBy('angsuran_ke', 'desc');
        } else {
            $query->orderBy('id', 'desc');
        }

        $angsuran = $query->paginate(20)->withQueryString();

        $riwayat = Angsuran::with(['penghuni', 'kasMasuk']);
        if ($user && $user->isWarga()) {
            $riwayat->where('penghuni_id', $user->penghuni?->id ?? 0);
        }
        $riwayat->where('jumlah_bayar', '>', 0)->whereNotNull('tanggal_bayar');

        if (!empty($tanggalDari) && !empty($tanggalSampai)) {
            $riwayat->whereBetween('tanggal_bayar', [$tanggalDari, $tanggalSampai]);
        } elseif (!empty($tanggalDari)) {
            $riwayat->whereDate('tanggal_bayar', '>=', $tanggalDari);
        } elseif (!empty($tanggalSampai)) {
            $riwayat->whereDate('tanggal_bayar', '<=', $tanggalSampai);
        } elseif (!$isAll && !empty($selectedBulan)) {
            $bagianBulan = explode('-', $selectedBulan);
            if (count($bagianBulan) === 2) {
                $riwayat->whereYear('tanggal_bayar', $bagianBulan[0])
                    ->whereMonth('tanggal_bayar', $bagianBulan[1]);
            }
        }

        if ($request->filled('nama')) {
            $nama = $request->nama;
            $riwayat->whereHas('penghuni', function ($q) use ($nama) {
                $q->where('nama_lengkap', 'like', '%' . $nama . '%')
                    ->orWhere('nik', 'like', '%' . $nama . '%');
            });
        }
        if ($request->filled('rumah')) {
            $rumah = $request->rumah;
            $riwayat->whereHas('penghuni', function ($q) use ($rumah) {
                $q->where('blok_kavling', 'like', '%' . $rumah . '%');
            });
        }
        if ($request->filled('search')) {
            $kata = $request->search;
            $riwayat->whereHas('penghuni', function ($q) use ($kata) {
                $q->where('nama_lengkap', 'like', '%' . $kata . '%')
                    ->orWhere('blok_kavling', 'like', '%' . $kata . '%')
                    ->orWhere('nik', 'like', '%' . $kata . '%');
            });
        }

        $totalNominalRiwayat = (float) (clone $riwayat)->sum('jumlah_bayar');
        $riwayatBayar = $riwayat->orderByDesc('tanggal_bayar')->orderByDesc('id')->paginate(10, ['*'], 'riwayat')->withQueryString();

        return view('pembayaran.index', compact(
            'angsuran',
            'stats',
            'availableMonths',
            'selectedBulan',
            'tanggalDari',
            'tanggalSampai',
            'isAll',
            'sort',
            'riwayatBayar',
            'totalNominalRiwayat'
        ));
    }

    public function create(Request $request)
    {
        $angsuran = null;
        if ($request->filled('angsuran_id')) {
            $angsuran = Angsuran::with('penghuni')->findOrFail($request->angsuran_id);
        }

        $penghuniList = Penghuni::where('status', 'aktif')
            ->with(['angsuran' => function ($q) {
                $q->whereIn('status', ['belum_bayar', 'terlambat', 'sebagian'])->orderBy('angsuran_ke');
            }])
            ->get();

        return view('pembayaran.create', compact('penghuniList', 'angsuran'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'angsuran_id' => 'required|exists:angsuran,id',
            'jumlah_bayar' => 'required|numeric|min:0',
            'tanggal_bayar' => 'required|date',
            'metode_bayar' => 'nullable|string|max:255',
            'no_referensi' => 'nullable|string|max:255',
            'keterangan' => 'nullable|string',
            'bukti_bayar' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        $buktiPath = null;
        if ($request->hasFile('bukti_bayar')) {
            $buktiPath = $request->file('bukti_bayar')->store('bukti-angsuran', 'public');
        }

        $angsuran = Angsuran::with('penghuni')->findOrFail($validated['angsuran_id']);
        $statusAwal = $angsuran->status;
        $jatuhTempoLewat = $angsuran->tanggal_jatuh_tempo && $angsuran->tanggal_jatuh_tempo->isPast();

        // Update angsuran
        $totalBayar = $angsuran->jumlah_bayar + $validated['jumlah_bayar'];
        $status = 'sebagian';
        if ($totalBayar >= $angsuran->jumlah_angsuran) {
            $status = 'lunas';
        }

        // Check if overdue
        if ($angsuran->tanggal_jatuh_tempo->isPast() && $status !== 'lunas') {
            $status = 'terlambat';
        }

        $angsuranData = [
            'jumlah_bayar' => $totalBayar,
            'tanggal_bayar' => $validated['tanggal_bayar'],
            'status' => $status,
            'keterangan' => $validated['keterangan'],
        ];

        if ($buktiPath) {
            $angsuranData['bukti_bayar'] = $buktiPath;
        }

        $angsuran->update($angsuranData);

        // Create kas masuk record
        $kategoriAngsuran = KategoriKas::firstOrCreate(
            ['nama_kategori' => 'Angsuran Rumah', 'jenis' => 'masuk'],
            ['keterangan' => 'Pembayaran angsuran rumah dari penghuni']
        );

        KasMasuk::create([
            'kategori_kas_id' => $kategoriAngsuran->id,
            'penghuni_id' => $angsuran->penghuni_id,
            'angsuran_id' => $angsuran->id,
            'tanggal' => $validated['tanggal_bayar'],
            'jumlah' => $validated['jumlah_bayar'],
            'metode_bayar' => $validated['metode_bayar'],
            'no_referensi' => $validated['no_referensi'],
            'keterangan' => 'Pembayaran angsuran ke-' . $angsuran->angsuran_ke . ' - ' . $angsuran->penghuni->nama_lengkap,
            'bukti_file' => $buktiPath,
            'created_by' => auth()->id(),
        ]);

        // Update sisa pembayaran, sisa tempo, dan tunggakan pada rekap
        $penghuni = $angsuran->penghuni;
        $penghuni->sisa_angsuran = $penghuni->sisa_angsuran - $validated['jumlah_bayar'];
        if ($penghuni->sisa_angsuran <= 0) {
            $penghuni->sisa_angsuran = 0;
            $penghuni->sisa_tempo = 0;
            $penghuni->tunggakan = null;
            $penghuni->status = 'lunas';
        } elseif ($status === 'lunas' && $statusAwal !== 'lunas') {
            if ((int) $penghuni->sisa_tempo > 0) {
                $penghuni->sisa_tempo = (int) $penghuni->sisa_tempo - 1;
            }
            if (($statusAwal === 'terlambat' || $jatuhTempoLewat) && (int) $penghuni->tunggakan > 0) {
                $sisaTunggakan = (int) $penghuni->tunggakan - 1;
                $penghuni->tunggakan = $sisaTunggakan > 0 ? $sisaTunggakan : null;
            }
        }
        $penghuni->save();

        return redirect()->route('pembayaran.index')->with('success', 'Pembayaran angsuran berhasil dicatat.');
    }

    public function edit(Angsuran $angsuran)
    {
        $this->pastikanPengelola();
        $angsuran->load(['penghuni', 'kasMasuk']);

        return view('pembayaran.edit', compact('angsuran'));
    }

    public function update(Request $request, Angsuran $angsuran)
    {
        $this->pastikanPengelola();
        $punyaBayar = (float) $angsuran->jumlah_bayar > 0;
        $aturan = [
            'angsuran_ke' => 'required|integer|min:1|max:1000',
            'tanggal_jatuh_tempo' => 'required|date',
            'jumlah_angsuran' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string',
            'alasan' => 'required|string|min:10|max:500',
            'asal' => 'nullable|integer',
        ];
        if ($punyaBayar) {
            $aturan['jumlah_bayar'] = 'required|numeric|min:1';
            $aturan['tanggal_bayar'] = 'required|date';
            $aturan['metode_bayar'] = 'nullable|string|max:255';
            $aturan['no_referensi'] = 'nullable|string|max:255';
            $aturan['bukti_bayar'] = 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120';
        }
        $validated = $request->validate($aturan);

        $angsuran->load(['penghuni', 'kasMasuk']);
        $bayarLama = (float) $angsuran->jumlah_bayar;
        $bayarBaru = $punyaBayar ? (float) $validated['jumlah_bayar'] : $bayarLama;
        $tagihanLama = (float) $angsuran->jumlah_angsuran;
        $tagihanBaru = (float) $validated['jumlah_angsuran'];
        $lunasLama = $angsuran->status === 'lunas';
        $lewatLama = $angsuran->tanggal_jatuh_tempo && $angsuran->tanggal_jatuh_tempo->isPast();
        $lewatBaru = Carbon::parse($validated['tanggal_jatuh_tempo'])->isPast();
        if ($bayarBaru <= 0) {
            $status = $lewatBaru ? 'terlambat' : 'belum_bayar';
        } elseif ($bayarBaru >= $tagihanBaru) {
            $status = 'lunas';
        } else {
            $status = $lewatBaru ? 'terlambat' : 'sebagian';
        }

        $buktiBaru = null;
        if ($punyaBayar && $request->hasFile('bukti_bayar')) {
            $buktiBaru = $request->file('bukti_bayar')->store('bukti-angsuran', 'public');
        }

        DB::transaction(function () use ($angsuran, $validated, $punyaBayar, $bayarLama, $bayarBaru, $tagihanLama, $tagihanBaru, $lunasLama, $lewatLama, $lewatBaru, $status, $buktiBaru) {
            $penghuni = $angsuran->penghuni;
            $sisa = (float) $penghuni->sisa_angsuran - ($bayarBaru - $bayarLama);
            $tertutupLama = $bayarLama > 0 && $bayarLama >= $tagihanLama;
            $tertutupBaru = $bayarBaru > 0 && $bayarBaru >= $tagihanBaru;
            if (!($tertutupLama && $tertutupBaru)) {
                $sisa += ($tagihanBaru - $tagihanLama);
            }
            $penghuni->sisa_angsuran = max(0, $sisa);
            if ((float) $penghuni->sisa_angsuran <= 0) {
                $penghuni->sisa_angsuran = 0;
                $penghuni->sisa_tempo = 0;
                $penghuni->tunggakan = null;
                $penghuni->status = 'lunas';
            } else {
                if ($penghuni->status === 'lunas') {
                    $penghuni->status = 'aktif';
                }
                if (!$lunasLama && $status === 'lunas' && (int) $penghuni->sisa_tempo > 0) {
                    $penghuni->sisa_tempo = (int) $penghuni->sisa_tempo - 1;
                }
                if ($lunasLama && $status !== 'lunas') {
                    $penghuni->sisa_tempo = (int) $penghuni->sisa_tempo + 1;
                }
                $this->sesuaikanTunggakan($penghuni, $lunasLama, $status === 'lunas', $lunasLama ? $lewatBaru : $lewatLama);
                if (!$lunasLama && $status !== 'lunas' && $lewatLama !== $lewatBaru) {
                    $tunggakan = (int) $penghuni->tunggakan;
                    if ($lewatLama && !$lewatBaru && $tunggakan > 0) {
                        $penghuni->tunggakan = $tunggakan - 1 > 0 ? $tunggakan - 1 : null;
                    }
                    if (!$lewatLama && $lewatBaru) {
                        $penghuni->tunggakan = $tunggakan + 1;
                    }
                }
            }
            $penghuni->save();

            $dataAngsuran = [
                'angsuran_ke' => (int) $validated['angsuran_ke'],
                'tanggal_jatuh_tempo' => $validated['tanggal_jatuh_tempo'],
                'jumlah_angsuran' => $tagihanBaru,
                'status' => $status,
                'keterangan' => $validated['keterangan'] ?? $angsuran->keterangan,
            ];
            if ($punyaBayar) {
                $dataAngsuran['jumlah_bayar'] = $bayarBaru;
                $dataAngsuran['tanggal_bayar'] = $validated['tanggal_bayar'];
            }
            if ($buktiBaru) {
                $dataAngsuran['bukti_bayar'] = $buktiBaru;
            }
            $buktiLama = $angsuran->bukti_bayar;
            $angsuran->update($dataAngsuran);
            if ($buktiBaru && $buktiLama && $buktiLama !== $buktiBaru) {
                $this->hapusBerkasAngsuran($buktiLama);
            }

            if ($punyaBayar) {
                $this->selaraskanKas($angsuran, $bayarBaru, $validated, $buktiBaru);
            }
        });

        return $this->kembaliSetelahTagihan($request, $angsuran, 'Data bayar bulanan berhasil diubah.');
    }

    public function destroyTagihan(Request $request, Angsuran $angsuran)
    {
        $this->pastikanPengelola();
        $request->validate([
            'alasan' => 'required|string|min:10|max:500',
            'asal' => 'nullable|integer',
        ]);

        $bukti = [];
        DB::transaction(function () use ($angsuran, &$bukti) {
            $bukti = $this->hapusTagihan($angsuran);
        });
        $this->bersihkanBerkas($bukti);

        return $this->kembaliSetelahTagihan($request, $angsuran, 'Data bayar bulanan berhasil dihapus.');
    }

    public function destroyTagihanMassal(Request $request)
    {
        $this->pastikanPengelola();
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:600',
            'ids.*' => 'integer|distinct|exists:angsuran,id',
            'alasan' => 'required|string|min:10|max:500',
        ]);

        $bukti = [];
        DB::transaction(function () use ($validated, &$bukti) {
            $baris = Angsuran::with('penghuni')->whereIn('id', $validated['ids'])->orderBy('id')->get();
            foreach ($baris as $angsuran) {
                $bukti = array_merge($bukti, $this->hapusTagihan($angsuran));
            }
        });
        $this->bersihkanBerkas($bukti);

        $jumlah = count($validated['ids']);

        return back()->with('success', $jumlah . ' data bayar bulanan berhasil dihapus.');
    }

    public function destroy(Request $request, Angsuran $angsuran)
    {
        $this->pastikanPengelola();
        abort_unless((float) $angsuran->jumlah_bayar > 0, 404);

        $validated = $request->validate([
            'alasan' => 'required|string|min:10|max:500',
        ]);

        $angsuran->load('penghuni');
        $lama = (float) $angsuran->jumlah_bayar;
        $lunasLama = $angsuran->status === 'lunas';
        $lewat = $angsuran->tanggal_jatuh_tempo && $angsuran->tanggal_jatuh_tempo->isPast();
        $bukti = $angsuran->bukti_bayar;

        DB::transaction(function () use ($angsuran, $lama, $lunasLama, $lewat, $validated) {
            $penghuni = $angsuran->penghuni;
            $penghuni->sisa_angsuran = (float) $penghuni->sisa_angsuran + $lama;
            if ($penghuni->status === 'lunas') {
                $penghuni->status = 'aktif';
            }
            if ($lunasLama) {
                $penghuni->sisa_tempo = (int) $penghuni->sisa_tempo + 1;
                $this->sesuaikanTunggakan($penghuni, true, false, $lewat);
            }
            $penghuni->save();

            KasMasuk::where('angsuran_id', $angsuran->id)->delete();
            PengambilanKwitansi::where('angsuran_id', $angsuran->id)->delete();

            $angsuran->update([
                'jumlah_bayar' => 0,
                'tanggal_bayar' => null,
                'status' => $lewat ? 'terlambat' : 'belum_bayar',
                'keterangan' => 'Pembayaran dihapus. Alasan: ' . $validated['alasan'],
                'bukti_bayar' => null,
            ]);
        });

        $this->hapusBerkasAngsuran($bukti);

        return redirect()->route('pembayaran.index')->with('success', 'Pembayaran angsuran berhasil dihapus.');
    }

    public function show(Angsuran $angsuran)
    {
        $this->pastikanBolehMelihat($angsuran);

        $angsuran->load(['penghuni.perumahan', 'kasMasuk', 'pengambilanKwitansi']);
        return view('pembayaran.show', compact('angsuran'));
    }

    public function bukti(Angsuran $angsuran)
    {
        $this->pastikanBolehMelihat($angsuran);
        $angsuran->loadMissing('kasMasuk');
        $path = $angsuran->bukti_bayar ?: $angsuran->kasMasuk?->bukti_file;
        abort_unless($path && Storage::disk('public')->exists($path), 404);

        return Storage::disk('public')->response($path);
    }

    private function pastikanBolehMelihat(Angsuran $angsuran): void
    {
        $user = auth()->user();
        if ($user && $user->isWarga() && $angsuran->penghuni_id !== $user->penghuni?->id) {
            abort(403, 'Anda tidak memiliki hak akses untuk melihat rincian pembayaran ini.');
        }
    }

    private function pastikanPengelola(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403, 'Perubahan pembayaran hanya untuk pengelola.');
    }

    private function sesuaikanTunggakan(Penghuni $penghuni, bool $lunasLama, bool $lunasBaru, bool $lewat): void
    {
        if (!$lewat || $lunasLama === $lunasBaru) {
            return;
        }

        $tunggakan = (int) $penghuni->tunggakan;
        if (!$lunasLama && $lunasBaru && $tunggakan > 0) {
            $penghuni->tunggakan = $tunggakan - 1 > 0 ? $tunggakan - 1 : null;
        }
        if ($lunasLama && !$lunasBaru) {
            $penghuni->tunggakan = $tunggakan + 1;
        }
    }

    private function selaraskanKas(Angsuran $angsuran, float $jumlahBaru, array $validated, ?string $buktiBaru): void
    {
        $daftar = KasMasuk::where('angsuran_id', $angsuran->id)->orderBy('id')->get();
        if ($daftar->isEmpty()) {
            return;
        }

        $terakhir = $daftar->last();
        $selisih = $jumlahBaru - (float) $daftar->sum('jumlah');
        $jumlahTerakhir = (float) $terakhir->jumlah + $selisih;
        $perubahan = [
            'tanggal' => $validated['tanggal_bayar'],
            'metode_bayar' => $validated['metode_bayar'] ?? $terakhir->metode_bayar,
            'no_referensi' => $validated['no_referensi'] ?? $terakhir->no_referensi,
            'keterangan' => $validated['keterangan'] ?: $terakhir->keterangan,
        ];
        if ($buktiBaru) {
            $perubahan['bukti_file'] = $buktiBaru;
        }

        if ($jumlahTerakhir <= 0) {
            $terakhir->delete();

            return;
        }

        $perubahan['jumlah'] = $jumlahTerakhir;
        $terakhir->update($perubahan);
    }

    private function kembaliSetelahTagihan(Request $request, Angsuran $angsuran, string $pesan)
    {
        $asal = (int) $request->input('asal');
        if ($asal > 0 && $asal === (int) $angsuran->penghuni_id) {
            return redirect()->route('penghuni.show', $asal)->with('success', $pesan);
        }

        return redirect()->route('pembayaran.index')->with('success', $pesan);
    }

    /**
     * Hapus satu baris tagihan bulanan beserta kas, kwitansi, dan berkasnya.
     * Sisa pembayaran berkurang sebesar tagihan yang belum tertutup pembayaran.
     *
     * @return list<string>
     */
    private function hapusTagihan(Angsuran $angsuran): array
    {
        $penghuni = $angsuran->penghuni()->lockForUpdate()->first();
        $tagihan = (float) $angsuran->jumlah_angsuran;
        $bayar = (float) $angsuran->jumlah_bayar;
        $lunas = $angsuran->status === 'lunas' || ($bayar > 0 && $bayar >= $tagihan);
        $lewat = $angsuran->tanggal_jatuh_tempo && $angsuran->tanggal_jatuh_tempo->isPast();
        $sisaTagihan = max(0, $tagihan - $bayar);

        $penghuni->sisa_angsuran = max(0, (float) $penghuni->sisa_angsuran - $sisaTagihan);
        if (!$lunas) {
            $penghuni->sisa_tempo = max(0, (int) $penghuni->sisa_tempo - 1);
            if ($lewat && (int) $penghuni->tunggakan > 0) {
                $sisaTunggakan = (int) $penghuni->tunggakan - 1;
                $penghuni->tunggakan = $sisaTunggakan > 0 ? $sisaTunggakan : null;
            }
        }
        $masihTagihan = Angsuran::where('penghuni_id', $penghuni->id)
            ->where('id', '!=', $angsuran->id)
            ->where('status', '!=', 'lunas')
            ->exists();
        if (!$masihTagihan) {
            $penghuni->sisa_angsuran = 0;
            $penghuni->sisa_tempo = 0;
            $penghuni->tunggakan = null;
            $penghuni->status = 'lunas';
        } elseif ((float) $penghuni->sisa_angsuran <= 0) {
            $penghuni->sisa_angsuran = 0;
            if ($penghuni->status === 'lunas') {
                $penghuni->status = 'aktif';
            }
        } elseif ($penghuni->status === 'lunas') {
            $penghuni->status = 'aktif';
        }
        $penghuni->save();

        $kas = KasMasuk::where('angsuran_id', $angsuran->id)->get();
        $bukti = array_values(array_filter(array_merge(
            [$angsuran->bukti_bayar],
            $kas->pluck('bukti_file')->all()
        )));
        KasMasuk::where('angsuran_id', $angsuran->id)->delete();
        PengambilanKwitansi::where('angsuran_id', $angsuran->id)->delete();
        $angsuran->delete();

        return $bukti;
    }

    private function bersihkanBerkas(array $berkas): void
    {
        foreach (array_unique($berkas) as $path) {
            if (!is_string($path) || $path === '') {
                continue;
            }
            if (str_starts_with($path, 'bukti-angsuran/')) {
                $this->hapusBerkasAngsuran($path);
                continue;
            }
            if (!str_starts_with($path, 'bukti-kas/')) {
                continue;
            }
            $masihDipakai = KasMasuk::where('bukti_file', $path)->exists()
                || KasKeluar::where('bukti_file', $path)->exists();
            if (!$masihDipakai && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function hapusBerkasAngsuran(?string $path): void
    {
        if (!$path || !str_starts_with($path, 'bukti-angsuran/')) {
            return;
        }
        $masihDipakai = Angsuran::where('bukti_bayar', $path)->exists()
            || KasMasuk::where('bukti_file', $path)->exists();
        if (!$masihDipakai && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
