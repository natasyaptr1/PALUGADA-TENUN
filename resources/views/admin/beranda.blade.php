@extends('layouts.app')

@section('title', 'Dashboard Admin - Palugada Bandar')

@section('content')

@php
    $db = \Illuminate\Support\Facades\DB::class;

    /*
    |--------------------------------------------------------------------------
    | PRODUK PALING BANYAK TERJUAL
    |--------------------------------------------------------------------------
    */

    $produkTerlaris = $db::table('detail_pesanan as dp')
        ->join('pesanan as ps', 'ps.id', '=', 'dp.pesanan_id')
        ->join('produk as p', 'p.id', '=', 'dp.produk_id')
        ->where('ps.status_pesanan', 'selesai')
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('pembayaran as pb')
                ->whereColumn('pb.pesanan_id', 'ps.id')
                ->where('pb.status_pembayaran', 'berhasil');
        })
        ->select('p.id', 'p.nama_produk')
        ->selectRaw('SUM(dp.jumlah) AS total_terjual')
        ->groupBy('p.id', 'p.nama_produk')
        ->orderByDesc('total_terjual')
        ->limit(5)
        ->get();

    $labelProduk = $produkTerlaris
        ->pluck('nama_produk')
        ->values()
        ->all();

    $dataProduk = $produkTerlaris
        ->pluck('total_terjual')
        ->map(fn ($nilai) => (int) $nilai)
        ->values()
        ->all();

    $totalUnitTerjual = array_sum($dataProduk);

    /*
    |--------------------------------------------------------------------------
    | PEMASUKAN KEUANGAN
    |--------------------------------------------------------------------------
    */

    $punyaTanggalSelesai =
        \Illuminate\Support\Facades\Schema::hasColumn(
            'pesanan',
            'tanggal_selesai'
        );

    $kolomTanggal = $punyaTanggalSelesai
        ? 'ps.tanggal_selesai'
        : 'ps.updated_at';

    $pesananSelesai = $db::table('pesanan as ps')
        ->where('ps.status_pesanan', 'selesai')
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('pembayaran as pb')
                ->whereColumn('pb.pesanan_id', 'ps.id')
                ->where('pb.status_pembayaran', 'berhasil');
        });

    $pemasukanBulanSelesai = (clone $pesananSelesai)
        ->whereBetween($db::raw($kolomTanggal), [
            now()->startOfMonth()->toDateTimeString(),
            now()->endOfMonth()->toDateTimeString()
        ])
        ->sum('ps.total');

    $pemasukanTahunSelesai = (clone $pesananSelesai)
        ->whereBetween($db::raw($kolomTanggal), [
            now()->startOfYear()->toDateTimeString(),
            now()->endOfYear()->toDateTimeString()
        ])
        ->sum('ps.total');

    /*
    |--------------------------------------------------------------------------
    | GRAFIK PEMASUKAN 12 BULAN TERAKHIR
    |--------------------------------------------------------------------------
    */

    $awalPeriode = now()->startOfMonth()->subMonths(11);
    $akhirPeriode = now()->endOfMonth();

    $rekapBulanan = (clone $pesananSelesai)
        ->whereBetween($db::raw($kolomTanggal), [
            $awalPeriode->toDateTimeString(),
            $akhirPeriode->toDateTimeString()
        ])
        ->selectRaw("
            DATE_FORMAT($kolomTanggal, '%Y-%m') AS bulan,
            SUM(ps.total) AS pemasukan
        ")
        ->groupByRaw(
            "DATE_FORMAT($kolomTanggal, '%Y-%m')"
        )
        ->pluck('pemasukan', 'bulan');

    $labelBulan = [];
    $dataPemasukan = [];

    for ($i = 0; $i < 12; $i++) {
        $tanggal = $awalPeriode->copy()->addMonths($i);
        $kunci = $tanggal->format('Y-m');

        $labelBulan[] = $tanggal
            ->locale('id')
            ->translatedFormat('M Y');

        $dataPemasukan[] = (float) (
            $rekapBulanan[$kunci] ?? 0
        );
    }

    $totalPemasukanPeriode = array_sum($dataPemasukan);

    /*
    |--------------------------------------------------------------------------
    | ANTREAN PESANAN PRIORITAS
    | Hanya yang perlu diproses atau dikirim
    | Pesanan paling lama ditampilkan pertama
    |--------------------------------------------------------------------------
    */

    $antreanPesanan = $db::table('pesanan as ps')
        ->join(
            'detail_pesanan as dp',
            'dp.pesanan_id',
            '=',
            'ps.id'
        )
        ->join(
            'produk as p',
            'p.id',
            '=',
            'dp.produk_id'
        )
        ->whereNull('ps.disembunyikan_admin_pada')
        ->whereIn('ps.status_pesanan', [
            'dibayar',
            'diproses'
        ])
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('pembayaran as pb')
                ->whereColumn('pb.pesanan_id', 'ps.id')
                ->where('pb.status_pembayaran', 'berhasil');
        })
        ->select(
            'ps.id',
            'ps.kode_pesanan',
            'ps.nama_penerima',
            'ps.tanggal_pesanan',
            'ps.status_pesanan'
        )
        ->selectRaw("
            GROUP_CONCAT(
                CONCAT(
                    p.nama_produk,
                    ' (',
                    dp.jumlah,
                    ' unit)'
                )
                SEPARATOR ', '
            ) AS daftar_produk
        ")
        ->groupBy(
            'ps.id',
            'ps.kode_pesanan',
            'ps.nama_penerima',
            'ps.tanggal_pesanan',
            'ps.status_pesanan'
        )
        ->orderBy('ps.tanggal_pesanan', 'asc')
        ->orderBy('ps.id', 'asc')
        ->limit(8)
        ->get();

@endphp

<style>
    /* ======================================
       GRAFIK BERANDA
       ====================================== */

    .admin-dashboard-chart-section {
        width: 100%;
        margin: 30px 0;
    }

    .admin-dashboard-chart-heading {
        margin-bottom: 20px;
    }

    .admin-dashboard-chart-heading h2 {
        margin: 0 0 7px;
        color: #163f32;
        font-size: 23px;
        font-weight: 700;
    }

    .admin-dashboard-chart-heading p {
        margin: 0;
        color: #718078;
        font-size: 14px;
    }

    .admin-dashboard-chart-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
        align-items: stretch;
    }

    .admin-dashboard-chart-card {
        display: flex;
        flex-direction: column;
        min-width: 0;
        padding: 24px;
        border: 1px solid #e1e8e2;
        border-radius: 17px;
        background: #fff;
        box-shadow: 0 5px 18px rgba(29,60,44,.04);
    }

    .admin-dashboard-chart-card h3 {
        margin: 0 0 7px;
        color: #163f32;
        font-size: 18px;
        font-weight: 700;
    }

    .admin-dashboard-chart-card p {
        margin: 0;
        color: #718078;
        font-size: 13px;
        line-height: 1.6;
    }

    .admin-chart-info {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-top: 18px;
        padding: 14px 16px;
        border-radius: 11px;
        background: #f5f9f6;
        border: 1px solid #e7eee8;
    }

    .admin-chart-info-main {
        display: flex;
        flex-direction: column;
        gap: 3px;
    }

    .admin-chart-info-main strong {
        color: #163f32;
        font-size: 22px;
        line-height: 1.3;
    }

    .admin-chart-info-main span {
        color: #718078;
        font-size: 12px;
    }

    .admin-chart-info-count {
        padding: 6px 11px;
        border: 1px solid #dae8de;
        border-radius: 20px;
        background: #fff;
        color: #3e7655;
        font-size: 12px;
        font-weight: 700;
    }

    .admin-chart-area {
        position: relative;
        width: 100%;
        height: 290px;
        margin-top: 22px;
    }

    .admin-chart-finance-area {
        height: 290px;
    }

    .admin-chart-caption {
        margin-top: 14px;
        color: #718078;
        font-size: 12px;
        text-align: center;
    }

    .admin-chart-footer {
        margin-top: auto;
        padding-top: 16px;
        border-top: 1px solid #edf1ed;
        color: #849188;
        font-size: 12px;
        line-height: 1.6;
    }

    .admin-chart-bottom-space {
        margin-bottom: 20px;
    }

    .admin-chart-empty {
        display: flex;
        align-items: center;
        justify-content: center;
        min-height: 290px;
        margin-top: 22px;
        padding: 20px;
        border: 1px dashed #d9e5da;
        border-radius: 12px;
        background: #f8faf8;
        color: #718078;
        font-size: 13px;
        text-align: center;
    }

    /* ======================================
       ANTREAN PESANAN PRIORITAS
       ====================================== */

    .bd-priority {
        margin: 30px 0;
    }

    .bd-priority-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 18px;
    }

    .bd-priority-head h2 {
        margin: 0 0 7px;
        color: #163f32;
        font-size: 22px;
        font-weight: 700;
    }

    .bd-priority-head p {
        margin: 0;
        color: #718078;
        font-size: 13px;
        line-height: 1.6;
    }

    .bd-priority-link {
        color: #176b40;
        font-size: 13px;
        font-weight: 700;
        text-decoration: none;
    }

    .bd-priority-link:hover {
        text-decoration: underline;
    }

    .bd-priority-card {
        overflow: hidden;
        background: #fff;
        border: 1px solid #e1e8e2;
        border-radius: 17px;
        box-shadow: 0 5px 18px rgba(29,60,44,.04);
    }

    .bd-priority-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 15px;
        padding: 17px 22px;
        background: #f5f9f6;
        border-bottom: 1px solid #e3ebe5;
    }

    .bd-priority-check-label {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        color: #314e3d;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .bd-priority-checkbox {
        width: 18px;
        height: 18px;
        margin: 0;
        accent-color: #167a45;
        cursor: pointer;
        flex-shrink: 0;
    }

    .bd-priority-checkbox:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .bd-priority-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 13px;
    }

    .bd-priority-selected {
        color: #62786b;
        font-size: 12px;
    }

    .bd-priority-button {
        min-height: 40px;
        padding: 10px 17px;
        background: #176b40;
        border: 0;
        border-radius: 9px;
        color: #fff;
        font-size: 12px;
        font-weight: 700;
        cursor: pointer;
    }

    .bd-priority-button:hover:not(:disabled) {
        background: #10552f;
    }

    .bd-priority-button:disabled {
        opacity: .45;
        cursor: not-allowed;
    }

    .bd-priority-row {
        display: grid;
        grid-template-columns: 25px minmax(0,1fr) 160px 100px;
        align-items: center;
        gap: 18px;
        padding: 19px 22px;
        border-bottom: 1px solid #edf1ed;
        transition: background .15s ease;
    }

    .bd-priority-row:hover {
        background: #fbfdfb;
    }

    .bd-priority-row.is-incompatible {
        opacity: .5;
    }

    .bd-priority-code {
        display: block;
        margin-bottom: 6px;
        color: #173f31;
        font-size: 14px;
        font-weight: 700;
    }

    .bd-priority-meta {
        color: #839087;
        font-size: 12px;
        line-height: 1.6;
    }

    .bd-priority-products {
        margin-top: 6px;
        color: #536b5d;
        font-size: 12px;
        line-height: 1.6;
        overflow-wrap: anywhere;
    }

    .bd-priority-status {
        display: inline-flex;
        width: fit-content;
        padding: 8px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .bd-priority-status.process {
        color: #95661d;
        background: #fff3df;
    }

    .bd-priority-status.ship {
        color: #236f43;
        background: #e9f6ed;
    }

    .bd-priority-detail {
        color: #176b40;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
    }

    .bd-priority-detail:hover {
        text-decoration: underline;
    }

    .bd-priority-footer {
        padding: 14px 22px;
        color: #829086;
        background: #fff;
        font-size: 12px;
        line-height: 1.6;
    }

    .bd-priority-empty {
        padding: 32px;
        color: #718078;
        text-align: center;
        font-size: 13px;
    }

    .bd-priority-alert {
        margin-bottom: 14px;
        padding: 13px 16px;
        border-radius: 10px;
        font-size: 13px;
    }

    .bd-priority-alert.success {
        background: #e9f6ed;
        color: #216c41;
    }

    .bd-priority-alert.error {
        background: #fff0ed;
        color: #a13c32;
    }

    @media (max-width: 1000px) {
        .admin-dashboard-chart-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 760px) {
        .bd-priority-head {
            align-items: flex-start;
            flex-direction: column;
        }

        .bd-priority-row {
            grid-template-columns: 25px minmax(0,1fr);
            gap: 12px;
        }

        .bd-priority-status,
        .bd-priority-detail {
            grid-column: 2;
        }

        .bd-priority-toolbar {
            align-items: flex-start;
            flex-direction: column;
        }

        .bd-priority-actions {
            width: 100%;
            justify-content: space-between;
        }
    }

    @media (max-width: 600px) {
        .admin-dashboard-chart-card {
            padding: 17px;
        }

        .admin-chart-area,
        .admin-chart-finance-area {
            height: 260px;
        }

        .admin-chart-info-main strong {
            font-size: 19px;
        }
    }
</style>

{{-- ======================================
     HEADER BERANDA
     ====================================== --}}

<section class="admin-page-head admin-page-head-v4">
    <div>
        <span class="eyebrow">
            DASHBOARD ADMIN
        </span>

        <h1>
            Selamat datang, {{ auth()->user()->nama }}
        </h1>

        <p>
            Ringkasan kondisi usaha dan perkembangan
            penjualan Palugada Bandar.
        </p>
    </div>
</section>

{{-- ======================================
     KARTU STATISTIK
     ====================================== --}}

<section
    class="admin-stat-grid admin-stat-grid-v4"
    aria-label="Ringkasan usaha"
>

    <article class="admin-stat-card admin-stat-card-v4">
        <div>
            <span class="admin-stat-label">
                Total Pesanan
            </span>

            <strong>{{ $jumlahPesanan }}</strong>

            <p>Pesanan yang tercatat</p>
        </div>
    </article>

    <article class="admin-stat-card admin-stat-card-v4">
        <div>
            <span class="admin-stat-label">
                Pemasukan Bulan Ini
            </span>

            <strong class="admin-money">
                Rp {{ number_format($pemasukanBulanSelesai, 0, ',', '.') }}
            </strong>

            <p>
                Tahun ini Rp
                {{ number_format($pemasukanTahunSelesai, 0, ',', '.') }}
            </p>
        </div>
    </article>

    <article class="admin-stat-card admin-stat-card-v4">
        <div>
            <span class="admin-stat-label">
                Target Belum Selesai
            </span>

            <strong>{{ $targetBelumSelesai }}</strong>

            <p>Target produksi masih berjalan</p>
        </div>
    </article>

    <article class="admin-stat-card admin-stat-card-v4 {{ $stokMenipis > 0 ? 'needs-attention' : '' }}">
        <div>
            <span class="admin-stat-label">
                Stok Menipis
            </span>

            <strong>{{ $stokMenipis }}</strong>

            <p>Produk dengan stok 3 atau kurang</p>
        </div>
    </article>

</section>

{{-- ======================================
     GRAFIK PENJUALAN DAN KEUANGAN
     ====================================== --}}

<section class="admin-dashboard-chart-section">

    <div class="admin-dashboard-chart-heading">
        <h2>Analisis Penjualan dan Keuangan</h2>

        <p>
            Produk terlaris dan perkembangan pemasukan
            berdasarkan pesanan yang telah selesai.
        </p>
    </div>

    <div class="admin-dashboard-chart-grid">

        {{-- GRAFIK PRODUK --}}
        <article class="admin-dashboard-chart-card">

            <h3>Produk Paling Banyak Terjual</h3>

            <p>
                Perbandingan jumlah unit dari lima produk
                dengan penjualan selesai terbanyak.
            </p>

            <div class="admin-chart-info">
                <div class="admin-chart-info-main">
                    <strong>
                        {{ number_format($totalUnitTerjual, 0, ',', '.') }}
                        unit
                    </strong>

                    <span>
                        Total unit dari lima produk terlaris
                    </span>
                </div>

                <span class="admin-chart-info-count">
                    {{ count($labelProduk) }} Produk
                </span>
            </div>

            @if (count($labelProduk) > 0)
                <div class="admin-chart-area">
                    <canvas id="grafikProdukTerlaris"></canvas>
                </div>
            @else
                <div class="admin-chart-empty">
                    Belum ada produk dari transaksi yang selesai.
                </div>
            @endif

            <div class="admin-chart-caption admin-chart-bottom-space">
                Sumbu vertikal: unit produk terjual.
            </div>

            <div class="admin-chart-footer">
                Data hanya dihitung dari pesanan berstatus
                selesai dan pembayaran berhasil.
            </div>
        </article>

        {{-- GRAFIK PEMASUKAN --}}
        <article class="admin-dashboard-chart-card">

            <h3>Pemasukan Keuangan Bulanan</h3>

            <p>
                Perkembangan pemasukan selama 12 bulan terakhir
                berdasarkan pesanan yang telah selesai.
            </p>

            <div class="admin-chart-info">
                <div class="admin-chart-info-main">
                    <strong>
                        Rp {{ number_format($totalPemasukanPeriode, 0, ',', '.') }}
                    </strong>

                    <span>
                        Total pemasukan 12 bulan terakhir
                    </span>
                </div>

                <span class="admin-chart-info-count">
                    12 Bulan
                </span>
            </div>

            <div class="admin-chart-area admin-chart-finance-area">
                <canvas id="grafikKeuanganBulanan"></canvas>
            </div>

            <div class="admin-chart-caption admin-chart-bottom-space">
                Sumbu vertikal: pemasukan dalam ribuan rupiah.
            </div>

            <div class="admin-chart-footer">
                Hanya pesanan selesai dan pembayaran berhasil
                yang masuk ke laporan pemasukan.
            </div>
        </article>

    </div>
</section>

{{-- ======================================
     ANTREAN PESANAN PRIORITAS
     SATU BAGIAN SAJA
     ====================================== --}}

<section class="bd-priority">

    <div class="bd-priority-head">
        <div>
            <h2>
                Pesanan yang Perlu Ditindaklanjuti
            </h2>

            <p>
                Pesanan paling lama diprioritaskan.
                Centang pesanan untuk memperbarui statusnya.
            </p>
        </div>

        <a
            class="bd-priority-link"
            href="{{ route('admin.pesanan.index', ['status' => 'perlu_tindakan']) }}"
        >
            Lihat Semua Pesanan
        </a>
    </div>

    @if (session('success'))
        <div class="bd-priority-alert success" role="status">
            {{ session('success') }}
        </div>
    @endif

    @if (session('error'))
        <div class="bd-priority-alert error" role="alert">
            {{ session('error') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="bd-priority-alert error" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bd-priority-card">

        <form
            method="POST"
            action="{{ route('admin.pesanan.status-massal') }}"
            id="form-priority-massal"
        >
            @csrf

            <input
                type="hidden"
                name="status_baru"
                id="priority-status-baru"
                value=""
            >

            {{-- TOOLBAR CHECKLIST --}}
            <div class="bd-priority-toolbar">

                <label class="bd-priority-check-label">
                    <input
                        type="checkbox"
                        class="bd-priority-checkbox"
                        id="priority-pilih-semua"
                        @disabled($antreanPesanan->isEmpty())
                    >

                    Pilih semua dengan status yang sama
                </label>

                <div class="bd-priority-actions">
                    <span
                        class="bd-priority-selected"
                        id="priority-jumlah-dipilih"
                    >
                        0 pesanan dipilih
                    </span>

                    <button
                        type="submit"
                        class="bd-priority-button"
                        id="priority-tombol-update"
                        disabled
                    >
                        Perbarui Status
                    </button>
                </div>
            </div>

            {{-- BARIS ANTREAN --}}
            @forelse ($antreanPesanan as $pesanan)

                @php
                    $perluDiproses =
                        $pesanan->status_pesanan === 'dibayar';
                @endphp

                <div class="bd-priority-row">

                    <input
                        type="checkbox"
                        name="pesanan_ids[]"
                        value="{{ $pesanan->id }}"
                        class="bd-priority-checkbox priority-item-check"
                        data-status="{{ $pesanan->status_pesanan }}"
                        aria-label="Pilih pesanan {{ $pesanan->kode_pesanan }}"
                    >

                    <div>
                        <strong class="bd-priority-code">
                            {{ $pesanan->kode_pesanan }}
                        </strong>

                        <div class="bd-priority-meta">
                            {{ $pesanan->nama_penerima }}

                            ·

                            {{ \Carbon\Carbon::parse(
                                $pesanan->tanggal_pesanan
                            )->format('d M Y, H:i') }}
                        </div>

                        <div class="bd-priority-products">
                            {{ $pesanan->daftar_produk }}
                        </div>
                    </div>

                    <div>
                        @if ($perluDiproses)
                            <span class="bd-priority-status process">
                                Perlu Diproses
                            </span>
                        @else
                            <span class="bd-priority-status ship">
                                Perlu Dikirim
                            </span>
                        @endif
                    </div>

                    <a
                        class="bd-priority-detail"
                        href="{{ route('admin.pesanan.show', $pesanan->id) }}"
                    >
                        Lihat Detail
                    </a>

                </div>

            @empty

                <div class="bd-priority-empty">
                    Tidak ada pesanan yang perlu diproses
                    atau dikirim saat ini.
                </div>

            @endforelse

            <div
                class="bd-priority-footer"
                id="priority-keterangan"
            >
                Centang pesanan yang ingin diperbarui.
                Pesanan dengan status berbeda harus
                diperbarui secara terpisah.
            </div>
        </form>

    </div>
</section>

{{-- ======================================
     JAVASCRIPT CHECKLIST PRIORITAS
     ====================================== --}}

<script>
document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById(
        'form-priority-massal'
    );

    if (!form) return;

    const checkbox = Array.from(
        form.querySelectorAll('.priority-item-check')
    );

    const pilihSemua = document.getElementById(
        'priority-pilih-semua'
    );

    const statusBaru = document.getElementById(
        'priority-status-baru'
    );

    const tombol = document.getElementById(
        'priority-tombol-update'
    );

    const jumlah = document.getElementById(
        'priority-jumlah-dipilih'
    );

    const keterangan = document.getElementById(
        'priority-keterangan'
    );

    const tujuanStatus = {
        dibayar: 'diproses',
        diproses: 'dikirim'
    };

    const labelStatus = {
        diproses: 'Diproses',
        dikirim: 'Dikirim'
    };

    function perbaruiTampilan() {

        const dipilih = checkbox.filter(
            item => item.checked
        );

        const statusAktif = dipilih.length
            ? dipilih[0].dataset.status
            : null;

        const tujuan = statusAktif
            ? tujuanStatus[statusAktif]
            : '';

        checkbox.forEach(item => {

            const cocok =
                !statusAktif ||
                item.dataset.status === statusAktif;

            item.disabled = !cocok;

            const baris = item.closest('.bd-priority-row');

            if (baris) {
                baris.classList.toggle(
                    'is-incompatible',
                    !cocok
                );
            }
        });

        statusBaru.value = tujuan || '';

        tombol.disabled = dipilih.length === 0 || !tujuan;

        jumlah.textContent =
            dipilih.length + ' pesanan dipilih';

        if (dipilih.length > 0 && tujuan) {

            tombol.textContent =
                'Ubah ke ' + labelStatus[tujuan];

            keterangan.textContent =
                dipilih.length +
                ' pesanan akan diperbarui menjadi ' +
                labelStatus[tujuan] +
                '. Hapus centang untuk memilih status lain.';

        } else {

            tombol.textContent = 'Perbarui Status';

            keterangan.textContent =
                'Centang pesanan yang ingin diperbarui. ' +
                'Pesanan dengan status berbeda ' +
                'diperbarui secara terpisah.';
        }

        const tersedia = checkbox.filter(
            item => !item.disabled
        );

        pilihSemua.checked =
            tersedia.length > 0 &&
            tersedia.every(item => item.checked);

        pilihSemua.indeterminate =
            dipilih.length > 0 &&
            !pilihSemua.checked;
    }

    checkbox.forEach(item => {
        item.addEventListener(
            'change',
            perbaruiTampilan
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

        perbaruiTampilan();
    });

    form.addEventListener('submit', function (event) {

        const dipilih = checkbox.filter(
            item => item.checked
        );

        if (dipilih.length === 0 || !statusBaru.value) {
            event.preventDefault();
            return;
        }

        const konfirmasi = confirm(
            'Perbarui ' +
            dipilih.length +
            ' pesanan menjadi ' +
            labelStatus[statusBaru.value] +
            '?'
        );

        if (!konfirmasi) {
            event.preventDefault();
        }
    });

    perbaruiTampilan();
});
</script>

{{-- ======================================
     GRAFIK CHART.JS
     ====================================== --}}

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>

<script>
(function () {

    if (typeof Chart === 'undefined') {
        console.error('Chart.js gagal dimuat.');
        return;
    }

    const labelProduk = @json($labelProduk);
    const dataProduk = @json($dataProduk).map(Number);

    const labelBulan = @json($labelBulan);
    const dataPemasukan = @json($dataPemasukan).map(Number);

    const hijauTua = '#163f32';
    const hijauBatang = '#168449';
    const hijauGaris = '#32a86b';

    /*
     * GRAFIK PRODUK TERLARIS
     */

    const canvasProduk = document.getElementById(
        'grafikProdukTerlaris'
    );

    if (canvasProduk && dataProduk.length > 0) {

        const jumlahMaksimum = Math.max(
            1,
            ...dataProduk
        );

        const batasYProduk = Math.max(
            2,
            Math.ceil(jumlahMaksimum * 1.25)
        );

        const pluginLabelUnit = {
            id: 'labelUnit',

            afterDatasetsDraw(chart) {
                const ctx = chart.ctx;
                const meta = chart.getDatasetMeta(0);

                meta.data.forEach((bar, index) => {

                    ctx.save();
                    ctx.textAlign = 'center';
                    ctx.textBaseline = 'bottom';
                    ctx.fillStyle = hijauTua;
                    ctx.font = 'bold 12px Arial';

                    ctx.fillText(
                        dataProduk[index] + ' unit',
                        bar.x,
                        bar.y - 8
                    );

                    ctx.restore();
                });
            }
        };

        new Chart(canvasProduk, {
            type: 'bar',

            data: {
                labels: labelProduk,

                datasets: [{
                    label: 'Unit Terjual',
                    data: dataProduk,
                    backgroundColor: hijauBatang,
                    hoverBackgroundColor: '#116b3a',
                    borderRadius: 5,
                    borderSkipped: false,
                    maxBarThickness: 48,
                    categoryPercentage: 0.65,
                    barPercentage: 0.75
                }]
            },

            plugins: [pluginLabelUnit],

            options: {
                responsive: true,
                maintainAspectRatio: false,

                layout: {
                    padding: {
                        top: 22,
                        right: 10,
                        bottom: 5
                    }
                },

                plugins: {
                    legend: {
                        display: false
                    },

                    tooltip: {
                        backgroundColor: hijauTua,
                        displayColors: false,
                        padding: 12,

                        callbacks: {
                            label(context) {
                                return context.parsed.y +
                                    ' unit terjual';
                            }
                        }
                    }
                },

                scales: {
                    y: {
                        min: 0,
                        max: batasYProduk,
                        beginAtZero: true,

                        grid: {
                            color: '#e9eeeb'
                        },

                        border: {
                            display: false
                        },

                        ticks: {
                            color: '#53655a',
                            precision: 0,
                            stepSize: jumlahMaksimum <= 10
                                ? 1
                                : undefined,
                            maxTicksLimit: 7
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        },

                        border: {
                            color: '#d6e0d8'
                        },

                        ticks: {
                            color: '#29463b',
                            maxRotation: 30,
                            minRotation: 0,

                            font: {
                                size: 11,
                                weight: '600'
                            },

                            callback(value) {
                                const nama =
                                    this.getLabelForValue(value);

                                return nama.length > 20
                                    ? nama.substring(0, 20) + '…'
                                    : nama;
                            }
                        }
                    }
                }
            }
        });
    }

    /*
     * GRAFIK GARIS PEMASUKAN BULANAN
     * TANPA GRAFIK BATANG
     */

    const canvasKeuangan = document.getElementById(
        'grafikKeuanganBulanan'
    );

    if (canvasKeuangan) {

        const pemasukanRibu = dataPemasukan.map(
            nilai => nilai / 1000
        );

        const tertinggi = Math.max(
            0,
            ...pemasukanRibu
        );

        const pilihanInterval = [
            10, 20, 50, 100, 200,
            500, 1000, 2000, 5000,
            10000, 20000, 50000, 100000
        ];

        const intervalY = pilihanInterval.find(
            nilai => Math.ceil(tertinggi / nilai) <= 6
        ) ?? Math.pow(
            10,
            Math.ceil(
                Math.log10(
                    Math.max(1, tertinggi / 5)
                )
            )
        );

        const maksimumY = Math.max(
            intervalY * 2,
            Math.ceil(tertinggi / intervalY) * intervalY
        );

        new Chart(canvasKeuangan, {
            type: 'line',

            data: {
                labels: labelBulan,

                datasets: [{
                    label: 'Pemasukan',
                    data: pemasukanRibu,
                    borderColor: hijauGaris,
                    backgroundColor: 'rgba(50,168,107,0.08)',
                    pointBackgroundColor: hijauGaris,
                    pointBorderColor: '#ffffff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    borderWidth: 3,
                    tension: 0.25,
                    fill: false
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                interaction: {
                    mode: 'index',
                    intersect: false
                },

                plugins: {
                    legend: {
                        display: true,
                        position: 'top',

                        labels: {
                            color: '#43584b',
                            usePointStyle: true,
                            padding: 16,

                            font: {
                                size: 12
                            }
                        }
                    },

                    tooltip: {
                        backgroundColor: hijauTua,
                        displayColors: false,
                        padding: 12,

                        callbacks: {
                            label(context) {
                                const rupiah =
                                    context.parsed.y * 1000;

                                return 'Pemasukan: Rp ' +
                                    rupiah.toLocaleString(
                                        'id-ID',
                                        {
                                            maximumFractionDigits: 0
                                        }
                                    );
                            }
                        }
                    }
                },

                scales: {
                    y: {
                        min: 0,
                        max: maksimumY,
                        beginAtZero: true,

                        title: {
                            display: true,
                            text: 'Ribu Rupiah',
                            color: '#718078',

                            font: {
                                size: 11
                            }
                        },

                        ticks: {
                            stepSize: intervalY,
                            maxTicksLimit: 8,
                            color: '#53655a',

                            callback(value) {
                                return Number(value)
                                    .toLocaleString('id-ID');
                            }
                        },

                        grid: {
                            color: '#e9eeeb'
                        },

                        border: {
                            display: false
                        }
                    },

                    x: {
                        grid: {
                            display: false
                        },

                        border: {
                            color: '#d6e0d8'
                        },

                        ticks: {
                            color: '#53655a',
                            maxRotation: 45,
                            minRotation: 0,

                            font: {
                                size: 10
                            }
                        }
                    }
                }
            }
        });
    }

})();
</script>

@endsection
