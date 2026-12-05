@extends('layouts.app')

@section('title', 'Data Penenun')

@section('content')

<style>
    /* STATUS PEKERJAAN PENENUN */

    .penenun-work-status {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 7px 12px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 700;
        white-space: nowrap;
    }

    .penenun-work-status::before {
        content: '';
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .penenun-work-status.available {
        color: #267449;
        background: #eaf6ed;
        border: 1px solid #cce7d3;
    }

    .penenun-work-status.busy {
        color: #7c8580;
        background: #f1f2f1;
        border: 1px solid #daddda;
    }

    .penenun-work-status.inactive {
        color: #a04a44;
        background: #fff0ee;
        border: 1px solid #f1d6d1;
    }

    .penenun-account-status {
        font-size: 12px;
        font-weight: 600;
    }

    .penenun-account-status.active {
        color: #267449;
    }

    .penenun-account-status.disabled {
        color: #a04a44;
    }

    .penenun-name-busy {
        color: #63736a;
    }

    .penenun-status-note {
        display: block;
        margin-top: 5px;
        color: #87918b;
        font-size: 11px;
    }
</style>

<div class="page-head">
    <div>
        <span class="eyebrow">
            PENGELOLAAN PENENUN
        </span>

        <h1>Data Penenun</h1>

        <p>
            Kelola akun penenun dan pantau ketersediaan
            pekerjaan untuk pemberian target produksi.
        </p>
    </div>

    <a
        class="btn btn-primary"
        href="{{ route('admin.penenun.create') }}"
    >
        Tambah Penenun
    </a>
</div>

{{-- PENCARIAN --}}
<form class="toolbar" method="GET">

    <input
        name="cari"
        value="{{ request('cari') }}"
        placeholder="Cari nama, email, atau kode..."
    >

    <button class="btn btn-secondary" type="submit">
        Cari
    </button>

</form>

{{-- TABEL DATA PENENUN --}}
<div class="table-card">

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Penenun</th>
                <th>Kontak</th>
                <th>Keahlian</th>
                <th>Status Akun</th>
                <th>Status Pekerjaan</th>
                <th>Aksi</th>
            </tr>
        </thead>

        <tbody>

            @forelse ($daftarPenenun as $penenun)

                @php
                    $sedangBekerja = in_array(
                        (int) $penenun->id,
                        $penenunSedangBekerjaIds ?? [],
                        true
                    );
                @endphp

                <tr>

                    <td>
                        <span class="badge">
                            {{ $penenun->profilPenenun?->kode_penenun ?? '-' }}
                        </span>
                    </td>

                    <td>
                        <strong class="{{ $sedangBekerja ? 'penenun-name-busy' : '' }}">
                            {{ $penenun->nama }}
                        </strong>

                        <br>

                        <small>{{ $penenun->email }}</small>
                    </td>

                    <td>
                        {{ $penenun->no_hp ?: '-' }}
                    </td>

                    <td>
                        @if (
                            $penenun->profilPenenun &&
                            $penenun->profilPenenun->daftarKeahlian->isNotEmpty()
                        )

                            <div class="skill-badges">

                                @foreach (
                                    $penenun->profilPenenun->daftarKeahlian
                                    as $itemK
                                )

                                    <span class="skill-tag">
                                        {{ $itemK->nama_keahlian }}
                                    </span>

                                @endforeach

                            </div>

                        @elseif (!empty($penenun->profilPenenun?->keahlian))

                            {{ $penenun->profilPenenun->keahlian }}

                        @else
                            -
                        @endif
                    </td>

                    {{-- STATUS AKUN --}}
                    <td>

                        @if ($penenun->status === 'aktif')

                            <span class="penenun-account-status active">
                                Aktif
                            </span>

                        @else

                            <span class="penenun-account-status disabled">
                                Nonaktif
                            </span>

                        @endif

                    </td>

                    {{-- STATUS PEKERJAAN --}}
                    <td>

                        @if ($sedangBekerja)

                            <span class="penenun-work-status busy">
                                Sedang Bekerja
                            </span>

                            <small class="penenun-status-note">
                                Target belum selesai
                            </small>

                        @elseif ($penenun->status !== 'aktif')

                            <span class="penenun-work-status inactive">
                                Tidak Tersedia
                            </span>

                            <small class="penenun-status-note">
                                Akun nonaktif
                            </small>

                        @else

                            <span class="penenun-work-status available">
                                Tersedia
                            </span>

                            <small class="penenun-status-note">
                                Dapat menerima target
                            </small>

                        @endif

                    </td>

                    {{-- AKSI --}}
                    <td class="actions">

                        <a href="{{ route('admin.penenun.edit', $penenun) }}">
                            Ubah
                        </a>

                        <form
                            method="POST"
                            action="{{ route('admin.penenun.destroy', $penenun) }}"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                onclick="return confirm('Hapus penenun ini?')"
                            >
                                Hapus
                            </button>

                        </form>

                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="7" class="empty">
                        Belum ada penenun.
                    </td>
                </tr>

            @endforelse

        </tbody>
    </table>

</div>

{{-- PAGINATION --}}
<div class="pagination">
    {{ $daftarPenenun->links() }}
</div>

@endsection
