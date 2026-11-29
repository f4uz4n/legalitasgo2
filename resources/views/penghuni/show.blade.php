@extends('layouts.admin')
@section('title', $penghuni->nama_lengkap)
@section('breadcrumb')
<li class="breadcrumb-item"><a href="{{ route('penghuni.index') }}">Pengangsur</a></li>
<li class="breadcrumb-item active">{{ $penghuni->nama_lengkap }}</li>
@endsection

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h4 class="fw-bold mb-0"><i class="bi bi-person-fill text-primary"></i> {{ $penghuni->nama_lengkap }}</h4>
    <div class="d-flex gap-2">
            <a href="{{ route('penghuni.edit', $penghuni) }}" class="btn btn-outline-primary">
            <i class="bi bi-pencil-square"></i> Edit Pengangsur
        </a>
        <a href="{{ route('pembayaran.create', ['angsuran_id' => $penghuni->angsuran->first(fn ($a) => $a->status !== 'lunas')?->id]) }}" class="btn btn-primary">
            <i class="bi bi-credit-card-2-front"></i> Bayar Angsuran
        </a>
    </div>
</div>

<!-- Info Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="content-card h-100">
            <div class="card-header">
                <span><i class="bi bi-person-vcard me-2"></i>Data Pribadi & Akun</span>
            </div>
            <div class="card-body">
                <p class="mb-2"><strong>NIK:</strong> {{ $penghuni->nik ?? '-' }}</p>
                <p class="mb-2"><strong>No. HP:</strong> {{ $penghuni->no_hp ?? '-' }}</p>
                <p class="mb-2"><strong>Email Kontak:</strong> {{ $penghuni->email ?? '-' }}</p>
                <p class="mb-2"><strong>Perumahan:</strong> {{ $penghuni->perumahan->nama_perumahan ?? '-' }}</p>
                <p class="mb-2"><strong>Blok/Kavling:</strong> <span class="badge bg-light text-primary border fw-bold">{{ $penghuni->blok_kavling }}</span></p>
                <p class="mb-2"><strong>Tipe:</strong> {{ $penghuni->tipe_rumah ?? '-' }}</p>
                <p class="mb-3"><strong>Status Unit:</strong>
                    @if($penghuni->status === 'lunas')
                        <span class="badge bg-success">Lunas</span>
                    @elseif($penghuni->status === 'aktif')
                        <span class="badge bg-primary">Aktif</span>
                    @else
                        <span class="badge bg-danger">Bermasalah</span>
                    @endif
                </p>

                <div class="pt-3 border-top">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="fw-bold text-dark small"><i class="bi bi-shield-lock-fill text-primary me-1"></i> Akun Login Portal</span>
                        @if($penghuni->user)
                            <span class="badge bg-success bg-opacity-10 text-success fw-semibold">Aktif</span>
                        @else
                            <span class="badge bg-secondary bg-opacity-10 text-secondary fw-semibold">Belum Ada</span>
                        @endif
                    </div>
                    @if($penghuni->user)
                        <div class="p-2 rounded-2 bg-light border">
                            <div class="small text-muted">Email Login:</div>
                            <div class="fw-bold small text-dark text-break">{{ $penghuni->user->email }}</div>
                            <div class="mt-1 d-flex align-items-center justify-content-between">
                                <span class="badge bg-primary bg-opacity-10 text-primary" style="font-size: 0.7rem;">Role: Warga</span>
                                <a href="{{ route('penghuni.edit', $penghuni) }}" class="small text-primary text-decoration-none">
                                    <i class="bi bi-key"></i> Reset Password
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="p-2 rounded-2 bg-light text-center border">
                            <span class="small text-muted d-block mb-1">Belum memiliki akun login.</span>
                            <a href="{{ route('penghuni.edit', $penghuni) }}" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.78rem;">
                                <i class="bi bi-person-plus"></i> Buat Akun Warga
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="content-card h-100">
            <div class="card-header"><span>Rekap Pembayaran</span></div>
            <div class="card-body">
                <p class="mb-2"><strong>Pembayaran:</strong> {{ $penghuni->jenis_pembayaran_label }}</p>
                <p class="mb-2"><strong>Tahun Pembelian:</strong> {{ $penghuni->tahun_pembelian ?? '-' }}</p>
                <p><strong>Harga:</strong><br><span class="fs-5 fw-bold text-primary">Rp {{ number_format($penghuni->harga_rumah, 0, ',', '.') }}</span></p>
                <p><strong>Uang Muka:</strong> Rp {{ number_format($penghuni->uang_muka, 0, ',', '.') }}</p>
                <p><strong>Angsuran:</strong> Rp {{ number_format($penghuni->angsuran_bulanan, 0, ',', '.') }}</p>
                <p><strong>Tempo:</strong> {{ $penghuni->tempo_label }}</p>
                <p><strong>Sisa Tempo:</strong> {{ $penghuni->sisa_tempo_label }}</p>
                <p><strong>Tunggakan:</strong> <span class="{{ (int) $penghuni->tunggakan > 0 ? 'text-danger fw-bold' : '' }}">{{ $penghuni->tunggakan_label }}</span></p>
                <p><strong>Sisa Pembayaran:</strong> <span class="fw-bold text-danger">Rp {{ number_format($penghuni->sisa_angsuran, 0, ',', '.') }}</span></p>
                <p><strong>Tanggal Akad:</strong> {{ $penghuni->tanggal_akad?->format('d/m/Y') ?? '-' }}</p>
                <div class="mt-3">
                    <small class="text-muted fw-semibold">Progress Pembayaran</small>
                    <div class="progress mt-1" style="height:10px">
                        <div class="progress-bar bg-{{ $penghuni->progress_bayar >= 100 ? 'success' : 'primary' }}" style="width:{{ $penghuni->progress_bayar }}%"></div>
                    </div>
                    <small class="fw-bold">{{ $penghuni->progress_bayar }}%</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="content-card h-100">
            <div class="card-header"><span>Status Legalitas</span></div>
            <div class="card-body">
                @if($penghuni->legalitas)
                    <p><strong>Jenis:</strong> {{ $penghuni->legalitas->jenis_sertifikat ?? '-' }}</p>
                    <p><strong>Status:</strong> <span class="badge bg-{{ $penghuni->legalitas->status_color }}">{{ $penghuni->legalitas->status_label }}</span></p>
                    <p><strong>Progress:</strong></p>
                    <div class="progress" style="height:10px">
                        <div class="progress-bar bg-success" style="width:{{ $penghuni->legalitas->progress_persen }}%"></div>
                    </div>
                    <small class="fw-bold">{{ $penghuni->legalitas->progress_persen }}%</small>
                    <p class="mt-2"><strong>Notaris:</strong> {{ $penghuni->legalitas->notaris ?? '-' }}</p>
                    <a href="{{ route('legalitas.show', $penghuni->legalitas) }}" class="btn btn-sm btn-outline-primary mt-2"><i class="bi bi-eye me-1"></i> Detail Legalitas</a>
                @else
                    <div class="text-center py-4">
                        <i class="bi bi-file-earmark-x fs-1 text-muted"></i>
                        <p class="text-muted mt-2">Belum ada data legalitas</p>
                        <a href="{{ route('legalitas.create') }}" class="btn btn-sm btn-primary">Tambah Legalitas</a>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Jadwal Angsuran -->
<div class="content-card">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <span><i class="bi bi-calendar3 me-2"></i>Jadwal Angsuran</span>
        @if(auth()->user()->isAdmin() && $penghuni->angsuran->isNotEmpty())
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-danger" id="btn-hapus-terpilih" disabled>Hapus terpilih</button>
            <button type="button" class="btn btn-sm btn-danger" id="btn-hapus-semua">Hapus semua</button>
        </div>
        @endif
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-modern">
                <thead>
                    <tr>
                        @if(auth()->user()->isAdmin())
                        <th style="width: 36px;">
                            <input type="checkbox" class="form-check-input" id="centang-semua-cicilan" title="Centang semua tagihan">
                        </th>
                        @endif
                        <th>Ke-</th>
                        <th>Jatuh Tempo</th>
                        <th>Jumlah</th>
                        <th>Tgl Bayar</th>
                        <th>Dibayar</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($penghuni->angsuran as $a)
                    <tr>
                        @if(auth()->user()->isAdmin())
                        <td>
                            <input type="checkbox" class="form-check-input centang-cicilan" value="{{ $a->id }}">
                        </td>
                        @endif
                        <td><span class="badge bg-light text-dark">{{ $a->angsuran_ke }}</span></td>
                        <td>{{ $a->tanggal_jatuh_tempo->format('d/m/Y') }}</td>
                        <td>Rp {{ number_format($a->jumlah_angsuran, 0, ',', '.') }}</td>
                        <td>{{ $a->tanggal_bayar?->format('d/m/Y') ?? '-' }}</td>
                        <td>{{ $a->jumlah_bayar > 0 ? 'Rp ' . number_format($a->jumlah_bayar, 0, ',', '.') : '-' }}</td>
                        <td><span class="badge badge-status bg-{{ $a->status_color }} bg-opacity-10 text-{{ $a->status_color }}">{{ $a->status_label }}</span></td>
                        <td>
                            <div class="d-inline-flex gap-1">
                            @if(auth()->user()->isAdmin())
                            <a href="{{ route('pembayaran.edit', ['angsuran' => $a, 'asal' => $penghuni->id]) }}" class="btn btn-sm btn-outline-warning" title="Ubah"><i class="bi bi-pencil"></i></a>
                            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-tagihan" title="Hapus"
                                    data-id="{{ $a->id }}"
                                    data-ke="{{ $a->angsuran_ke }}"
                                    data-nama="{{ $penghuni->nama_lengkap }}">
                                <i class="bi bi-trash"></i>
                            </button>
                            @endif
                            @if($a->status !== 'lunas' && auth()->user()->isAdmin())
                            <a href="{{ route('pembayaran.create', ['angsuran_id' => $a->id]) }}" class="btn btn-sm btn-primary rounded-3"><i class="bi bi-cash me-1"></i> Bayar</a>
                            @elseif($a->status === 'lunas')
                            <span class="text-success"><i class="bi bi-check-circle"></i></span>
                            @endif
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@if(auth()->user()->isAdmin())
@include('pembayaran._modal_hapus_tagihan')
@endif
@endsection
