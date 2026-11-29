@extends('layouts.admin')
@section('title', 'Ubah Data Bayar Bulanan')
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('pembayaran.index') }}">Cicilan Angsuran</a></li>
<li class="breadcrumb-item active">Ubah Data Bayar Bulanan</li>
@endsection

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card-custom bg-white p-4 p-md-5 mb-4">
            <div class="d-flex align-items-center gap-2 mb-4 pb-3 border-bottom">
                <div class="p-2 rounded-3 bg-warning text-dark d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                    <i class="bi bi-pencil-square fs-5"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0 text-dark">Ubah Data Bayar Bulanan</h5>
                    <small class="text-muted">Perubahan tagihan yang belum lunas ikut menyesuaikan sisa pembayaran. Alasan wajib diisi.</small>
                </div>
            </div>

            <div class="p-3 mb-4 rounded-3 border" style="background-color: #eff6ff; border-color: #bfdbfe !important;">
                <div class="fw-bold text-dark">{{ $angsuran->penghuni->nama_lengkap }}</div>
                <div class="text-secondary small">Blok {{ $angsuran->penghuni->blok_kavling }} · Angsuran ke-{{ $angsuran->angsuran_ke }} · Tagihan Rp {{ number_format($angsuran->jumlah_angsuran, 0, ',', '.') }}</div>
            </div>

            <form action="{{ route('pembayaran.update', $angsuran) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <input type="hidden" name="asal" value="{{ request('asal') }}">
                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Angsuran ke <span class="text-danger">*</span></label>
                        <input type="number" name="angsuran_ke" class="form-control @error('angsuran_ke') is-invalid @enderror" value="{{ old('angsuran_ke', $angsuran->angsuran_ke) }}" min="1" required>
                        @error('angsuran_ke')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Jatuh tempo <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_jatuh_tempo" class="form-control @error('tanggal_jatuh_tempo') is-invalid @enderror" value="{{ old('tanggal_jatuh_tempo', optional($angsuran->tanggal_jatuh_tempo)->format('Y-m-d')) }}" required>
                        @error('tanggal_jatuh_tempo')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Nominal tagihan (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_angsuran" class="form-control @error('jumlah_angsuran') is-invalid @enderror" value="{{ old('jumlah_angsuran', (int) $angsuran->jumlah_angsuran) }}" min="1" required>
                        @error('jumlah_angsuran')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @if((float) $angsuran->jumlah_bayar > 0)
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Jumlah yang dibayar (Rp) <span class="text-danger">*</span></label>
                        <input type="number" name="jumlah_bayar" class="form-control @error('jumlah_bayar') is-invalid @enderror" value="{{ old('jumlah_bayar', (int) $angsuran->jumlah_bayar) }}" min="1" required>
                        @error('jumlah_bayar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Tanggal pembayaran <span class="text-danger">*</span></label>
                        <input type="date" name="tanggal_bayar" class="form-control @error('tanggal_bayar') is-invalid @enderror" value="{{ old('tanggal_bayar', optional($angsuran->tanggal_bayar)->format('Y-m-d')) }}" required>
                        @error('tanggal_bayar')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Metode pembayaran</label>
                        @php $metode = old('metode_bayar', $angsuran->kasMasuk->metode_bayar ?? 'Transfer Bank'); @endphp
                        <select name="metode_bayar" class="form-select">
                            @foreach(['Transfer Bank', 'Tunai', 'QRIS', 'Cek / Giro'] as $pilihan)
                            <option value="{{ $pilihan }}" {{ $metode === $pilihan ? 'selected' : '' }}>{{ $pilihan }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Nomor referensi</label>
                        <input type="text" name="no_referensi" class="form-control" value="{{ old('no_referensi', $angsuran->kasMasuk->no_referensi ?? '') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Ganti lampiran bukti</label>
                        <input type="file" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <small class="text-muted">Kosongkan jika bukti yang ada tetap dipakai.</small>
                        @if($angsuran->bukti_bayar || $angsuran->kasMasuk?->bukti_file)
                        <div class="mt-2">
                            <a href="{{ route('pembayaran.bukti', $angsuran) }}" target="_blank" class="btn btn-sm btn-outline-success">Lihat bukti saat ini</a>
                        </div>
                        @endif
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Catatan pembayaran</label>
                        <textarea name="keterangan" class="form-control" rows="2">{{ old('keterangan', $angsuran->keterangan) }}</textarea>
                    </div>
                    @endif
                    <div class="col-12">
                        <label class="form-label fw-semibold">Alasan perubahan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control @error('alasan') is-invalid @enderror" rows="3" required minlength="10" placeholder="Contoh: nominal salah ketik, tanggal bayar diperbaiki">{{ old('alasan') }}</textarea>
                        @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        <small class="text-muted">Minimal 10 karakter. Alasan ini tersimpan di log aktivitas pengelola.</small>
                    </div>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                    <a href="{{ route('pembayaran.index') }}" class="btn btn-light border">Kembali</a>
                    <button type="submit" class="btn btn-warning fw-bold">Simpan perubahan</button>
                </div>
            </form>
        </div>

        <div class="card-custom bg-white p-4 p-md-5 border border-danger mb-4">
            <h5 class="fw-bold text-danger mb-2">Hapus data bayar bulanan</h5>
            <p class="text-muted small">Baris tagihan ini dihapus. Jika sudah ada pembayaran, riwayat bayar, kas, dan bukti lampirannya ikut terhapus. Alasan wajib diisi.</p>
            <form action="{{ route('pembayaran.tagihan.destroy', $angsuran) }}" method="POST" onsubmit="return confirm('Hapus data bayar bulanan ini?');">
                @csrf
                @method('DELETE')
                <input type="hidden" name="asal" value="{{ request('asal') }}">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Alasan penghapusan <span class="text-danger">*</span></label>
                    <textarea name="alasan" class="form-control @error('alasan') is-invalid @enderror" rows="3" required minlength="10" placeholder="Contoh: tagihan bulan ini dobel">{{ old('alasan') }}</textarea>
                    @error('alasan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="btn btn-danger">Hapus tagihan ini</button>
            </form>
        </div>

        @if((float) $angsuran->jumlah_bayar > 0)
        <div class="card-custom bg-white p-4 p-md-5 border border-danger">
            <h5 class="fw-bold text-danger mb-2">Hapus pembayaran saja</h5>
            <p class="text-muted small">Tagihan bulanannya tetap ada. Nominal yang sudah dibayar dikembalikan ke sisa tagihan dan catatan kas yang terkait dihilangkan. Alasan wajib diisi.</p>
            <form action="{{ route('pembayaran.destroy', $angsuran) }}" method="POST" onsubmit="return confirm('Hapus pembayaran cicilan ini?');">
                @csrf
                @method('DELETE')
                <div class="mb-3">
                    <label class="form-label fw-semibold">Alasan penghapusan <span class="text-danger">*</span></label>
                    <textarea name="alasan" class="form-control" rows="3" required minlength="10" placeholder="Contoh: pembayaran tercatat dobel"></textarea>
                </div>
                <button type="submit" class="btn btn-outline-danger">Hapus pembayaran</button>
            </form>
        </div>
        @endif
    </div>
</div>
@endsection
