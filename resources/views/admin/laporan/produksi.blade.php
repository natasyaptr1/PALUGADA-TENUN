@extends('layouts.app')

@section('title', 'Laporan Produksi - Palugada Bandar')

@section('content')
@include('admin.laporan.partials.styles')

<style>
    /* Bagian bawah laporan */
    .pl-report-footer {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        flex-wrap: wrap;
        margin-top: 24px;
    }

    /* Tombol kembali */
    .pl-report-footer-back {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 20px;
        border-radius: 12px;
        background: #123b2e;
        color: #ffffff !important;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: background 0.2s ease;
    }

    .pl-report-footer-back:hover {
        background: #205743;
        color: #ffffff !important;
    }

    /* Pagination di kanan bawah */
    .pl-report-footer .pl-report-pagination {
        margin: 0;
        display: flex;
        align-items: center;
        justify-content: flex-end;
        flex: 1;
        min-width: 0;
    }

    @media (max-width: 768px) {
        .pl-report-footer {
            flex-direction: column;
            align-items: stretch;
        }

        .pl-report-footer-back {
            width: 100%;
        }

        .pl-report-footer .pl-report-pagination {
            justify-content: center;
            width: 100%;
        }
    }
</style>

<div class="pl-report">

    {{-- HEADER LAPORAN --}}
    <header class="pl-report-head">
        <p class="pl-report-eyebrow">
            Laporan / Produksi
        </p>

        <h1>Laporan Produksi</h1>

        <p class="pl-report-subtitle">
            Rekap target dan hasil produksi tenun
            berdasarkan produk, penenun, dan periode target.
        </p>
    </header>

    {{-- PENCARIAN, FILTER DAN EXPORT --}}
    <form
        class="pl-report-toolbar"
        method="GET"
        action="{{ route('admin.laporan.produksi') }}"
    >

        <label class="pl-report-search">
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Cari produk, kode, atau nama penenun..."
                aria-label="Cari laporan produksi"
            >
        </label>

        {{-- FILTER --}}
        <details class="pl-report-filter">

            <summary>
                <span aria-hidden="true">☷</span>
                Filter
            </summary>

            <div class="pl-report-filter-panel">

                <div class="pl-report-filter-grid">

                    <div class="pl-report-field">
                        <label for="tanggal_mulai">
                            Mulai target dari
                        </label>

                        <input
                            id="tanggal_mulai"
                            type="date"
                            name="tanggal_mulai"
                            value="{{ request('tanggal_mulai') }}"
                        >
                    </div>

                    <div class="pl-report-field">
                        <label for="tanggal_akhir">
                            Mulai target sampai
                        </label>

                        <input
                            id="tanggal_akhir"
                            type="date"
                            name="tanggal_akhir"
                            value="{{ request('tanggal_akhir') }}"
                        >
                    </div>

                    <div class="pl-report-field">

                        <label for="status">
                            Status produksi
                        </label>

                        <select
                            id="status"
                            name="status"
                        >

                            <option value="">
                                Semua status
                            </option>

                            <option
                                value="berjalan"
                                @selected(request('status') === 'berjalan')
                            >
                                Berjalan
                            </option>

                            <option
                                value="selesai"
                                @selected(request('status') === 'selesai')
                            >
                                Selesai
                            </option>

                            <option
                                value="dibatalkan"
                                @selected(request('status') === 'dibatalkan')
                            >
                                Dibatalkan
                            </option>

                        </select>
                    </div>

                </div>

                {{-- AKSI FILTER --}}
                <div class="pl-report-filter-actions">

                    <a
                        class="pl-report-btn pl-report-btn-light"
                        href="{{ route('admin.laporan.produksi') }}"
                    >
                        Reset
                    </a>

                    <button
                        class="pl-report-btn pl-report-btn-primary"
                        type="submit"
                    >
                        Terapkan Filter
                    </button>

                </div>
            </div>
        </details>

        <span class="pl-report-toolbar-spacer"></span>

        {{-- EXPORT PDF --}}
        <a
            class="pl-report-btn pl-report-btn-pdf"
            href="{{ route('admin.laporan.produksi.pdf', request()->query()) }}"
        >
            ↓ PDF
        </a>

        {{-- EXPORT EXCEL --}}
        <a
            class="pl-report-btn pl-report-btn-excel"
            href="{{ route('admin.laporan.produksi.excel', request()->query()) }}"
        >
            ↓ Excel
        </a>

    </form>

    {{-- VALIDASI ERROR --}}
    @if ($errors->any())
        <div class="pl-report-error">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- TABEL LAPORAN --}}
    <section class="pl-report-card">

        <div class="pl-report-card-head">
            <div>
                <h2>
                    Detail Target dan Realisasi Produksi
                </h2>

                <p>
                    Hasil produksi merupakan akumulasi
                    seluruh catatan hasil pada setiap target.
                </p>
            </div>
        </div>

        <div class="pl-report-table-wrap">

            <table class="pl-report-table">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Produk</th>
                        <th>Penenun</th>
                        <th>Tanggal Mulai</th>
                        <th>Target Selesai</th>
                        <th>Selesai Aktual</th>
                        <th>Target</th>
                        <th>Hasil</th>
                        <th>Sisa</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @forelse ($laporan as $item)

                        @php
                            $hasil = (int) ($item->total_selesai ?? 0);
                        @endphp

                        <tr>

                            <td>
                                {{ $laporan->firstItem() + $loop->index }}
                            </td>

                            <td>
                                <strong>
                                    {{ $item->produk?->nama_produk ?? '-' }}
                                </strong>

                                <br>

                                <small class="pl-report-muted">
                                    {{ $item->produk?->kode_produk ?? '-' }}
                                </small>
                            </td>

                            <td>
                                {{ $item->penenun?->nama ?? '-' }}
                            </td>

                            <td>
                                {{ $item->tanggal_mulai?->format('d/m/Y') ?? '-' }}
                            </td>

                            <td>
                                {{ $item->tanggal_deadline?->format('d/m/Y') ?? '-' }}
                            </td>

                            <td>
                                {{
                                    $item->status === 'selesai'
                                    && $item->tanggal_selesai_aktual
                                        ? \Illuminate\Support\Carbon::parse(
                                            $item->tanggal_selesai_aktual
                                          )->format('d/m/Y')
                                        : '-'
                                }}
                            </td>

                            <td>
                                {{ number_format($item->jumlah_target, 0, ',', '.') }}
                            </td>

                            <td>
                                {{ number_format($hasil, 0, ',', '.') }}
                            </td>

                            <td>
                                {{
                                    number_format(
                                        max(
                                            0,
                                            (int) $item->jumlah_target - $hasil
                                        ),
                                        0,
                                        ',',
                                        '.'
                                    )
                                }}
                            </td>

                            <td>
                                <span class="pl-report-badge {{
                                    $item->status === 'selesai'
                                        ? 'success'
                                        : (
                                            $item->status === 'dibatalkan'
                                                ? 'danger'
                                                : 'pending'
                                        )
                                }}">
                                    {{ ucfirst($item->status) }}
                                </span>
                            </td>

                        </tr>

                    @empty

                        <tr>
                            <td
                                colspan="10"
                                class="pl-report-empty"
                            >
                                Tidak ada data produksi yang sesuai
                                dengan pencarian atau filter.
                            </td>
                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </section>

    {{-- FOOTER: TOMBOL KEMBALI DAN PAGINATION --}}
    <div class="pl-report-footer">

        <a
            href="{{ route('admin.laporan') }}"
            class="pl-report-footer-back"
        >
            Kembali
        </a>

        @if ($laporan->hasPages())

            <div class="pl-report-pagination">
                {{ $laporan->appends(request()->query())->links() }}
            </div>

        @endif

    </div>

</div>
@endsection
