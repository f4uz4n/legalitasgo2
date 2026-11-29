<div class="modal fade" id="modalHapusTagihan" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="form-hapus-tagihan" method="POST" action="{{ route('pembayaran.tagihan.massal') }}">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Hapus data bayar bulanan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3" id="teks-hapus-tagihan">Tagihan yang dipilih akan dihapus beserta riwayat pembayarannya.</p>
                    <div class="kotak-id"></div>
                    <label class="form-label fw-semibold" for="alasan-hapus-tagihan">Alasan penghapusan</label>
                    <textarea id="alasan-hapus-tagihan" name="alasan" class="form-control" rows="3" required minlength="10" placeholder="Minimal 10 karakter"></textarea>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

@once
@push('scripts')
<script>
function isiFormHapusTagihan(ids, pesan) {
    const form = document.getElementById('form-hapus-tagihan');
    if (!form || !ids.length) {
        return;
    }
    form.querySelector('[name=alasan]').value = '';
    const kotak = form.querySelector('.kotak-id');
    kotak.innerHTML = '';
    ids.forEach(function (id) {
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = id;
        kotak.appendChild(input);
    });
    document.getElementById('teks-hapus-tagihan').textContent = pesan;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('modalHapusTagihan')).show();
}

function sinkronTombolHapusTagihan() {
    const tombol = document.getElementById('btn-hapus-terpilih');
    if (!tombol) {
        return;
    }
    const jumlah = document.querySelectorAll('.centang-cicilan:checked').length;
    tombol.disabled = jumlah === 0;
    tombol.textContent = jumlah > 0 ? 'Hapus terpilih (' + jumlah + ')' : 'Hapus terpilih';
}

document.addEventListener('change', function (event) {
    if (event.target.id === 'centang-semua-cicilan') {
        document.querySelectorAll('.centang-cicilan').forEach(function (kotak) {
            kotak.checked = event.target.checked;
        });
        sinkronTombolHapusTagihan();
    }
    if (event.target.classList.contains('centang-cicilan')) {
        sinkronTombolHapusTagihan();
    }
});

document.addEventListener('click', function (event) {
    const terpilih = event.target.closest('#btn-hapus-terpilih');
    if (terpilih) {
        const ids = Array.from(document.querySelectorAll('.centang-cicilan:checked')).map(function (kotak) {
            return kotak.value;
        });
        isiFormHapusTagihan(ids, 'Hapus ' + ids.length + ' data bayar bulanan yang dipilih? Riwayat pembayarannya ikut terhapus.');
    }

    const semua = event.target.closest('#btn-hapus-semua');
    if (semua) {
        const ids = Array.from(document.querySelectorAll('.centang-cicilan')).map(function (kotak) {
            return kotak.value;
        });
        isiFormHapusTagihan(ids, 'Hapus semua data bayar bulanan yang tampil (' + ids.length + ' tagihan)? Riwayat pembayarannya ikut terhapus.');
    }

    const satu = event.target.closest('.btn-hapus-tagihan');
    if (satu) {
        isiFormHapusTagihan(
            [satu.getAttribute('data-id')],
            'Hapus tagihan ke-' + satu.getAttribute('data-ke') + ' milik ' + satu.getAttribute('data-nama') + '? Riwayat pembayarannya ikut terhapus.'
        );
    }
});
</script>
@endpush
@endonce
