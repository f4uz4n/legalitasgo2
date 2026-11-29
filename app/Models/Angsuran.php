<?php

namespace App\Models;

use App\Models\KasKeluar;
use App\Models\KasMasuk;
use App\Models\PengambilanKwitansi;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Angsuran extends Model
{
    use HasFactory;

    protected $table = 'angsuran';

    protected $fillable = [
        'penghuni_id',
        'angsuran_ke',
        'jumlah_angsuran',
        'tanggal_jatuh_tempo',
        'tanggal_bayar',
        'jumlah_bayar',
        'denda',
        'status',
        'keterangan',
        'bukti_bayar',
    ];

    protected $casts = [
        'tanggal_jatuh_tempo' => 'date',
        'tanggal_bayar' => 'date',
        'jumlah_angsuran' => 'decimal:2',
        'jumlah_bayar' => 'decimal:2',
        'denda' => 'decimal:2',
    ];

    public function penghuni()
    {
        return $this->belongsTo(Penghuni::class);
    }

    public function kasMasuk()
    {
        return $this->hasOne(KasMasuk::class);
    }

    public function pengambilanKwitansi()
    {
        return $this->hasOne(PengambilanKwitansi::class);
    }

    public function getIsOverdueAttribute()
    {
        return $this->status === 'belum_bayar' && $this->tanggal_jatuh_tempo->isPast();
    }

    public function getStatusLabelAttribute()
    {
        return match($this->status) {
            'belum_bayar' => 'Belum Bayar',
            'lunas' => 'Lunas',
            'sebagian' => 'Sebagian',
            'terlambat' => 'Terlambat',
            default => $this->status,
        };
    }

    public function getStatusColorAttribute()
    {
        return match($this->status) {
            'belum_bayar' => 'warning',
            'lunas' => 'success',
            'sebagian' => 'info',
            'terlambat' => 'danger',
            default => 'secondary',
        };
    }

    /**
     * Batalkan pembayaran cicilan ini dan hapus kas yang terkait.
     * Sisa pembayaran pengangsur bertambah sebesar nominal yang dibatalkan.
     */
    public function batalkanPembayaran(?string $alasan = null): void
    {
        $bukti = [];

        DB::transaction(function () use ($alasan, &$bukti) {
            $penghuni = $this->penghuni()->lockForUpdate()->first();
            $lama = (float) $this->jumlah_bayar;
            $lunasLama = $this->status === 'lunas' || ($lama > 0 && $lama >= (float) $this->jumlah_angsuran);
            $lewat = $this->tanggal_jatuh_tempo && $this->tanggal_jatuh_tempo->isPast();
            $bukti = array_values(array_filter(array_merge(
                [$this->bukti_bayar],
                KasMasuk::where('angsuran_id', $this->id)->pluck('bukti_file')->all()
            )));

            if ($penghuni && $lama > 0) {
                $penghuni->sisa_angsuran = (float) $penghuni->sisa_angsuran + $lama;
                if ($penghuni->status === 'lunas') {
                    $penghuni->status = 'aktif';
                }
                if ($lunasLama) {
                    $penghuni->sisa_tempo = (int) $penghuni->sisa_tempo + 1;
                    if ($lewat) {
                        $penghuni->tunggakan = (int) $penghuni->tunggakan + 1;
                    }
                }
                $penghuni->save();
            }

            KasMasuk::where('angsuran_id', $this->id)->delete();
            PengambilanKwitansi::where('angsuran_id', $this->id)->delete();

            if ($lama > 0) {
                $this->update([
                    'jumlah_bayar' => 0,
                    'tanggal_bayar' => null,
                    'status' => $lewat ? 'terlambat' : 'belum_bayar',
                    'keterangan' => $alasan ? 'Pembayaran dihapus. Alasan: ' . $alasan : $this->keterangan,
                    'bukti_bayar' => null,
                ]);
            }
        });

        foreach (array_unique($bukti) as $path) {
            $this->hapusBuktiJikaLonggar($path);
        }
    }

    private function hapusBuktiJikaLonggar(string $path): void
    {
        $boleh = str_starts_with($path, 'bukti-angsuran/') || str_starts_with($path, 'bukti-kas/');
        if (!$boleh) {
            return;
        }
        $masihDipakai = self::where('bukti_bayar', $path)->exists()
            || KasMasuk::where('bukti_file', $path)->exists()
            || KasKeluar::where('bukti_file', $path)->exists();
        if (!$masihDipakai && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
