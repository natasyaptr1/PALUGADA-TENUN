@extends('layouts.app')

@section('title', 'Pesanan - Palugada Bandar')

@section('content')

<style>
    .pesanan-revisi-note {
        margin: 0 0 16px;
        color: #738178;
        font-size: 12px;
        line-height: 1.6;
    }

    .pesanan-bulk-panel {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        padding: 17px 20px;
        margin: 18px 0;
        background: #f5f9f6;
        border: 1px solid #dce7df;
        border-radius: 14px;
    }

    .pesanan-bulk-info {
        display: flex;
        flex-direction: column;
        gap: 5px;
    }

    .pesanan-bulk-info strong {
        color: #163f32;
        font-size: 14px;
        font-weight: 700;
    }

    .pesanan-bulk-info small {
        color: #718078;
        font-size: 12px;
        line-height: 1.5;
    }

    .pesanan-bulk-controls {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 14px;
    }

    .pesanan-bulk-count {
        color: #41624e;
        font-size: 12px;
        font-weight: 700;
    }

    .pesanan-bulk-button {
        min-height: 40px;
        padding: 10px 17px;
        border: 0;
        border-radius: 9px;
        background: #176b40;
        color: #fff;
        font-family: inherit;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .pesanan-bulk-button:hover:not(:disabled) {
        background: #10552f;
    }

    .pesanan-bulk-button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .pesanan-bulk-check {
        width: 18px;
        height: 18px;
        margin: 0;
        accent-color: #176b40;
        cursor: pointer;
    }

    .pesanan-bulk-check:disabled {
        opacity: .35;
        cursor: not-allowed;
    }

    .pesanan-bulk-row-selected {
        background: #f3faf5;
    }

    .pesanan-bulk-row-incompatible {
        background: #fafafa;
    }

    .pesanan-bulk-feedback {
        padding: 13px 16px;
        margin-bottom: 15px;
        border-radius: 10px;
        font-size: 13px;
        line-height: 1.6;
    }

    .pesanan-bulk-feedback.success {
        color: #216c41;
        background: #e8f5ec;
        border: 1px solid #d0e8d7;
    }

    .pesanan-bulk-feedback.error {
        color: #9e433a;
        background: #fff0ed;
        border: 1px solid #f0d4ce;
    }

    .pesanan-bulk-table {
        overflow-x: auto;
    }

    .pesanan-bulk-table table {
        min-width: 1080px;
    }

    .pesanan-bulk-checkbox-cell {
        width: 46px;
        text-align: center;
    }

    @media (max-width: 700px) {
        .pesanan-bulk-panel {
            flex-direction: column;
            align-items: stretch;
        }

        .pesanan-bulk-controls {
            flex-direction: column;
            align-items: stretch;
        }

        .pesanan-bulk-button {
            width: 100%;
        }
    }
</style>

{{-- HEADER PESANAN --}}

<div class="page-head admin-page-head-v4">
    <div>
        <span class="eyebrow">PENJUALAN</span>

        <h1>Pesanan</h1>

        <p>
            Pantau dan kelola pesanan yang sudah dibayar,
            dimulai dari pesanan paling lama.
        </p>
    </div>
</div>

{{-- NOTIFIKASI --}}

@if (session('success'))
    <div class="pesanan-bulk-feedback success" role="status">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div class="pesanan-bulk-feedback error" role="alert">
        {{ session('error') }}
    </div>
@endif

@if ($errors->any())
    <div class="pesanan-bulk-feedback error" role="alert">
        <strong>Periksa pembaruan pesanan:</strong>

        <ul>
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- PENCARIAN DAN FILTER STATUS --}}

<form
    class="toolbar admin-toolbar-v4 pesanan-toolbar"
    method="GET"
    action="{{ route('admin.pesanan.index') }}"
>
    <input
        type="search"
        name="cari"
        value="{{ request('cari') }}"
        placeholder="Cari kode pesanan, pembeli, atau penerima..."
        aria-label="Cari pesanan"
    >

    <select
        name="status"
        aria-label="Filter status pesanan"
    >
        <option value="">
            Semua Status
        </option>

        <option
            value="belum_diproses"
            @selected(request('status') === 'belum_diproses')
        >
            Belum Diproses
        </option>

        <option
            value="diproses"
            @selected(request('status') === 'diproses')
        >
            Diproses
        </option>

        <option
            value="dikirim"
            @selected(request('status') === 'dikirim')
        >
            Dikirim
        </option>

        <option
            value="belum_dikirim"
            @selected(in_array(
                request('status'),
                ['belum_dikirim', 'perlu_tindakan'],
                true
            ))
        >
            Belum Dikirim
        </option>

        <option
            value="selesai"
            @selected(request('status') === 'selesai')
        >
            Selesai
        </option>
    </select>

    <button
        type="submit"
        class="btn btn-secondary"
    >
        Cari
    </button>

    @if (request()->filled('cari') || request()->filled('status'))
        <a
            class="btn btn-outline"
            href="{{ route('admin.pesanan.index') }}"
        >
            Reset
        </a>
    @endif
</form>

<p class="pesanan-revisi-note">
    Hanya pesanan dengan pembayaran berhasil yang ditampilkan.
    Urutan dari pesanan paling lama ke terbaru.
    Centang pesanan dengan status yang sama untuk pembaruan sekaligus.
</p>

{{-- FORM PEMBARUAN STATUS MASSAL --}}

<form
    id="form-pesanan-massal"
    method="POST"
    action="{{ route('admin.pesanan.status-massal') }}"
>
    @csrf

    <input
        type="hidden"
        name="status_baru"
        id="pesanan-status-tujuan"
        value=""
    >

    <div class="pesanan-bulk-panel">

        <div class="pesanan-bulk-info">
            <strong>Perbarui Status Pesanan</strong>

            <small id="pesanan-petunjuk-massal">
                Centang pesanan yang ingin diperbarui.
            </small>
        </div>

        <div class="pesanan-bulk-controls">

            <span
                id="pesanan-jumlah-dipilih"
                class="pesanan-bulk-count"
            >
                0 pesanan dipilih
            </span>

            <button
                type="submit"
                id="pesanan-tombol-perbarui"
                class="pesanan-bulk-button"
                disabled
            >
                Perbarui Status
            </button>

        </div>
    </div>
</form>

{{-- TABEL PESANAN --}}

<div class="table-card pesanan-bulk-table">

    <table>
        <thead>
            <tr>
                <th class="pesanan-bulk-checkbox-cell">
                    <input
                        type="checkbox"
                        id="pesanan-pilih-semua"
                        class="pesanan-bulk-check"
                        aria-label="Pilih semua pesanan dengan status yang sama"
                    >
                </th>

                <th style="width:50px;">No</th>
                <th>Kode Pesanan</th>
                <th>Pembeli</th>
                <th>Tanggal</th>

                <th style="text-align:center; width:90px;">
                    Item
                </th>

                <th>Total</th>
                <th>Pembayaran</th>
                <th>Status Pesanan</th>

                <th style="min-width:150px; text-align:right;">
                    Aksi
                </th>
            </tr>
        </thead>

        <tbody>

            @forelse ($daftarPesanan as $index => $pesanan)

                @php
                    $pembayaranTerbaru =
                        $pesanan->pembayaran->first();

                    $pembayaranBerhasil =
                        $pesanan->pembayaran->contains(
                            'status_pembayaran',
                            'berhasil'
                        );

                    $statusBisaDiperbarui = in_array(
                        $pesanan->status_pesanan,
                        ['dibayar', 'diproses', 'dikirim'],
                        true
                    );

                    $bolehDicentang =
                        $statusBisaDiperbarui &&
                        $pembayaranBerhasil;

                    $bolehHapus =
                        $pesanan->status_pesanan === 'batal'
                        && !$pesanan->pembayaran->contains(
                            fn ($bayar) => in_array(
                                $bayar->status_pembayaran,
                                ['menunggu', 'berhasil'],
                                true
                            )
                        );
                @endphp

                <tr class="pesanan-bulk-row">

                    {{-- CHECKLIST --}}
                    <td class="pesanan-bulk-checkbox-cell">
                        <input
                            type="checkbox"
                            class="pesanan-bulk-check pesanan-check-item"
                            name="pesanan_ids[]"
                            form="form-pesanan-massal"
                            value="{{ $pesanan->id }}"
                            data-status="{{ $pesanan->status_pesanan }}"
                            aria-label="Pilih pesanan {{ $pesanan->kode_pesanan }}"
                            @disabled(!$bolehDicentang)
                        >
                    </td>

                    {{-- NOMOR --}}
                    <td>
                        {{ $daftarPesanan->firstItem()
                            ? $daftarPesanan->firstItem() + $index
                            : $index + 1 }}
                    </td>

                    {{-- KODE PESANAN --}}
                    <td>
                        <a href="{{ route('admin.pesanan.show', $pesanan) }}">
                            <strong>
                                {{ $pesanan->kode_pesanan }}
                            </strong>
                        </a>
                    </td>

                    {{-- PEMBELI --}}
                    <td>
                        <div class="pesanan-buyer-info">

                            <strong>
                                {{ $pesanan->pembeli?->nama ?? '-' }}
                            </strong>

                            <small>
                                {{ $pesanan->pembeli?->email ?? '-' }}
                            </small>

                        </div>
                    </td>

                    {{-- TANGGAL --}}
                    <td>
                        {{ $pesanan->tanggal_pesanan?->translatedFormat('d M Y, H:i') ?? '-' }}
                    </td>

                    {{-- ITEM --}}
                    <td style="text-align:center;">
                        {{ $pesanan->detail_count ?? 0 }} item
                    </td>

                    {{-- TOTAL --}}
                    <td>
                        <span class="pesanan-total">
                            {{ \App\Support\LabelPesanan::formatRupiah($pesanan->total) }}
                        </span>

                        @if ((float) ($pesanan->ongkir ?? 0) > 0)
                            <small class="pesanan-ongkir-note">
                                Termasuk ongkir
                                {{ \App\Support\LabelPesanan::formatRupiah($pesanan->ongkir) }}
                            </small>
                        @endif
                    </td>

                    {{-- PEMBAYARAN --}}
                    <td>
                        @if ($pembayaranTerbaru)

                            <div class="pesanan-payment-cell">

                                <span class="pesanan-payment-method">
                                    {{ \App\Support\LabelPesanan::labelMetodePembayaran($pembayaranTerbaru->metode) }}
                                </span>

                                <span class="{{ \App\Support\LabelPesanan::classStatusPembayaran($pembayaranTerbaru->status_pembayaran) }}">
                                    {{ \App\Support\LabelPesanan::labelStatusPembayaran($pembayaranTerbaru->status_pembayaran) }}
                                </span>

                            </div>

                        @else
                            -
                        @endif
                    </td>

                    {{-- STATUS PESANAN --}}
                    <td>
                        <span class="{{ \App\Support\LabelPesanan::classStatusPesanan($pesanan->status_pesanan) }}">
                            {{ \App\Support\LabelPesanan::labelStatusPesanan($pesanan->status_pesanan) }}
                        </span>
                    </td>

                    {{-- AKSI --}}
                    <td class="aksi-pesanan">

                        <div
                            class="actions actions-kanan"
                            style="display:flex; align-items:center; justify-content:flex-end; gap:12px;"
                        >
                            <a href="{{ route('admin.pesanan.show', $pesanan) }}">
                                Detail
                            </a>

                            @if ($bolehHapus)
                                <form
                                    method="POST"
                                    action="{{ route('admin.pesanan.destroy', $pesanan) }}"
                                    onsubmit="return confirm('Hapus pesanan ini dari daftar Admin? Riwayat transaksi tetap disimpan.')"
                                    style="margin:0;"
                                >
                                    @csrf
                                    @method('DELETE')

                                    <button
                                        type="submit"
                                        style="border:none; background:transparent; padding:0; color:#c0392b; cursor:pointer; font:inherit;"
                                    >
                                        Hapus
                                    </button>
                                </form>
                            @endif

                        </div>
                    </td>

                </tr>

            @empty
                <tr>
                    <td colspan="10" class="empty">
                        Tidak ada pesanan yang sudah dibayar
                        atau sesuai dengan filter.
                    </td>
                </tr>
            @endforelse

        </tbody>
    </table>
</div>

{{-- PAGINATION --}}
<div class="pagination">
    {{ $daftarPesanan->links('vendor.pagination.palugada') }}
</div>

{{-- JAVASCRIPT CHECKLIST --}}

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById(
        'form-pesanan-massal'
    );

    const pilihSemua = document.getElementById(
        'pesanan-pilih-semua'
    );

    const statusTujuan = document.getElementById(
        'pesanan-status-tujuan'
    );

    const tombol = document.getElementById(
        'pesanan-tombol-perbarui'
    );

    const jumlah = document.getElementById(
        'pesanan-jumlah-dipilih'
    );

    const petunjuk = document.getElementById(
        'pesanan-petunjuk-massal'
    );

    if (!form || !pilihSemua || !statusTujuan || !tombol) {
        return;
    }

    const checkbox = Array.from(
        document.querySelectorAll(
            '.pesanan-check-item:not(:disabled)'
        )
    );

    const tujuanBerikutnya = {
        dibayar: 'diproses',
        diproses: 'dikirim',
        dikirim: 'selesai'
    };

    const labelTujuan = {
        diproses: 'Diproses',
        dikirim: 'Dikirim',
        selesai: 'Selesai'
    };

    function perbaruiPilihan() {

        const terpilih = checkbox.filter(
            item => item.checked
        );

        const statusAktif = terpilih.length
            ? terpilih[0].dataset.status
            : null;

        const tujuan = statusAktif
            ? tujuanBerikutnya[statusAktif]
            : '';

        // Cegah penggabungan status yang berbeda.
        checkbox.forEach(item => {

            const cocok =
                !statusAktif ||
                item.dataset.status === statusAktif;

            item.disabled = !cocok;

            const baris = item.closest('tr');

            if (baris) {
                baris.classList.toggle(
                    'pesanan-bulk-row-selected',
                    item.checked
                );

                baris.classList.toggle(
                    'pesanan-bulk-row-incompatible',
                    !cocok
                );
            }
        });

        statusTujuan.value = tujuan || '';

        tombol.disabled =
            terpilih.length === 0 || !tujuan;

        jumlah.textContent =
            terpilih.length + ' pesanan dipilih';

        if (tujuan && terpilih.length > 0) {

            tombol.textContent =
                'Ubah ke ' + labelTujuan[tujuan];

            petunjuk.textContent =
                'Pesanan terpilih akan menjadi ' +
                labelTujuan[tujuan] +
                '. Pesanan dengan status berbeda ' +
                'harus diperbarui terpisah.';

        } else {

            tombol.textContent = 'Perbarui Status';

            petunjuk.textContent =
                'Centang pesanan yang ingin diperbarui.';
        }

        const tersedia = checkbox.filter(
            item => !item.disabled
        );

        pilihSemua.disabled = checkbox.length === 0;

        pilihSemua.checked =
            tersedia.length > 0 &&
            tersedia.every(item => item.checked);

        pilihSemua.indeterminate =
            terpilih.length > 0 &&
            !pilihSemua.checked;
    }

    checkbox.forEach(item => {
        item.addEventListener(
            'change',
            perbaruiPilihan
        );
    });

    pilihSemua.addEventListener('change', function () {

        if (!this.checked) {

            checkbox.forEach(item => {
                item.checked = false;
            });

        } else {

            const sudahDipilih = checkbox.find(
                item => item.checked
            );

            const patokan = sudahDipilih || checkbox[0];

            if (patokan) {

                const status = patokan.dataset.status;

                checkbox.forEach(item => {
                    item.checked =
                        item.dataset.status === status;
                });
            }
        }

        perbaruiPilihan();
    });

    form.addEventListener('submit', function (event) {

        const terpilih = checkbox.filter(
            item => item.checked
        );

        if (terpilih.length === 0 || !statusTujuan.value) {
            event.preventDefault();
            return;
        }

        const setuju = confirm(
            'Perbarui ' +
            terpilih.length +
            ' pesanan menjadi ' +
            labelTujuan[statusTujuan.value] +
            '?'
        );

        if (!setuju) {
            event.preventDefault();
        }
    });

    perbaruiPilihan();
});
</script>

@endsection
