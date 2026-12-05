@extends('layouts.app')

@section('title', 'Laporan Stok - Palugada Bandar')

@section('content')
@include('admin.laporan.partials.styles')

<div class="pl-report">
    <header class="pl-report-head">
        <p class="pl-report-eyebrow">Laporan / Stok</p>
        <h1>Laporan Mutasi Stok</h1>
        <p class="pl-report-subtitle">
            Riwayat perubahan persediaan akibat produksi,
            penjualan, dan penyesuaian.
        </p>
    </header>

    <form class="pl-report-toolbar"
          method="GET"
          action="{{ route('admin.laporan.stok') }}">

        <label class="pl-report-search">
            <input type="search"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="Cari produk, kode, catatan, atau kode pesanan..."
                   aria-label="Cari mutasi stok">
        </label>

        <details class="pl-report-filter">
            <summary>
                <span aria-hidden="true">☷</span> Filter
            </summary>

            <div class="pl-report-filter-panel">
                <div class="pl-report-filter-grid">

                    <div class="pl-report-field">
                        <label for="tanggal_mulai">Tanggal dari</label>
                        <input id="tanggal_mulai"
                               type="date"
                               name="tanggal_mulai"
                               value="{{ request('tanggal_mulai') }}">
                    </div>

                    <div class="pl-report-field">
                        <label for="tanggal_akhir">Tanggal sampai</label>
                        <input id="tanggal_akhir"
                               type="date"
                               name="tanggal_akhir"
                               value="{{ request('tanggal_akhir') }}">
                    </div>

                    <div class="pl-report-field">
                        <label for="jenis_mutasi">Jenis mutasi</label>
                        <select id="jenis_mutasi" name="jenis_mutasi">
                            <option value="">Semua jenis</option>
                            @foreach ([
                                'masuk' => 'Masuk',
                                'keluar' => 'Keluar',
                                'penyesuaian' => 'Penyesuaian'
                            ] as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(request('jenis_mutasi') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="pl-report-field">
                        <label for="sumber">Sumber mutasi</label>
                        <select id="sumber" name="sumber">
                            <option value="">Semua sumber</option>
                            @foreach ([
                                'produksi' => 'Produksi',
                                'penjualan' => 'Penjualan',
                                'non_penjualan' => 'Non-penjualan'
                            ] as $value => $label)
                                <option value="{{ $value }}"
                                    @selected(request('sumber') === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="pl-report-filter-actions">
                    <a class="pl-report-btn pl-report-btn-light"
                       href="{{ route('admin.laporan.stok') }}">
                        Reset
                    </a>
                    <button class="pl-report-btn pl-report-btn-primary"
                            type="submit">
                        Terapkan Filter
                    </button>
                </div>
            </div>
        </details>

        <span class="pl-report-toolbar-spacer"></span>

        <a class="pl-report-btn pl-report-btn-pdf"
           href="{{ route('admin.laporan.stok.pdf', request()->query()) }}">
            ↓ PDF
        </a>

        <a class="pl-report-btn pl-report-btn-excel"
           href="{{ route('admin.laporan.stok.excel', request()->query()) }}">
            ↓ Excel
        </a>
    </form>

    @if ($errors->any())
        <div class="pl-report-error">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="pl-report-card">
        <div class="pl-report-card-head">
            <div>
                <h2>Riwayat Mutasi Stok</h2>
                <p>
                    Setiap baris mewakili satu pencatatan
                    perubahan stok.
                </p>
            </div>
        </div>

        <div class="pl-report-table-wrap">
            <table class="pl-report-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Tanggal</th>
                        <th>Kode Produk</th>
                        <th>Produk</th>
                        <th>Jenis Mutasi</th>
                        <th>Jumlah</th>
                        <th>Sumber</th>
                        <th>Referensi</th>
                        <th>Catatan</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($riwayatMutasi as $item)
                        @php
                            $referensi = $item->detailPesanan?->pesanan?->kode_pesanan
                                ?? (
                                    $item->hasilProduksi?->targetProduksi
                                        ? 'Target #' . $item->hasilProduksi->targetProduksi->id
                                        : '-'
                                );
                        @endphp

                        <tr>
                            <td>
                                {{ $riwayatMutasi->firstItem() + $loop->index }}
                            </td>
                            <td>
                                {{ $item->tanggal_mutasi?->format('d/m/Y H:i') ?? '-' }}
                            </td>
                            <td>
                                {{ $item->stok?->produk?->kode_produk ?? '-' }}
                            </td>
                            <td>
                                <strong>
                                    {{ $item->stok?->produk?->nama_produk ?? '-' }}
                                </strong>
                            </td>
                            <td>
                                <span class="pl-report-badge {{
                                    $item->jenis_mutasi === 'masuk'
                                        ? 'success'
                                        : ($item->jenis_mutasi === 'keluar'
                                            ? 'pending' : '')
                                }}">
                                    {{ ucfirst($item->jenis_mutasi) }}
                                </span>
                            </td>
                            <td>
                                {{ number_format($item->jumlah, 0, ',', '.') }}
                            </td>
                            <td>
                                {{ ucfirst(str_replace('_', ' ', $item->sumber)) }}
                            </td>
                            <td>{{ $referensi }}</td>
                            <td>{{ $item->catatan ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="pl-report-empty">
                                Belum ada riwayat mutasi yang sesuai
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
        <a href="{{ route('admin.laporan') }}"
           class="pl-report-footer-back">
            Kembali 
        </a>

        @if ($riwayatMutasi->hasPages())
            @php
                $riwayatMutasi->appends(request()->except('page'));
                $awal = max(1, $riwayatMutasi->currentPage() - 2);
                $akhir = min($riwayatMutasi->lastPage(), $riwayatMutasi->currentPage() + 2);
            @endphp

            <nav class="pl-report-page-links" aria-label="Halaman stok">
                @if ($riwayatMutasi->onFirstPage())
                    <span class="disabled">‹ Sebelumnya</span>
                @else
                    <a href="{{ $riwayatMutasi->previousPageUrl() }}">‹ Sebelumnya</a>
                @endif

                @for ($halaman = $awal; $halaman <= $akhir; $halaman++)
                    @if ($halaman === $riwayatMutasi->currentPage())
                        <span class="active" aria-current="page">{{ $halaman }}</span>
                    @else
                        <a href="{{ $riwayatMutasi->url($halaman) }}">{{ $halaman }}</a>
                    @endif
                @endfor

                @if ($riwayatMutasi->hasMorePages())
                    <a href="{{ $riwayatMutasi->nextPageUrl() }}">Berikutnya ›</a>
                @else
                    <span class="disabled">Berikutnya ›</span>
                @endif
            </nav>
        @endif
    </div>
</div>
@endsection
