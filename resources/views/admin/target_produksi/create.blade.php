@extends('layouts.app')

@section('title', 'Buat Target Produksi - Palugada Bandar')

@section('content')

<style>
    /* Status pilihan penenun */

    .tp-penenun-help {
        display: block;
        margin-top: 7px;
        color: #718078;
        font-size: 12px;
        line-height: 1.5;
    }

    .tp-penenun-select option:disabled {
        color: #999999;
        background-color: #eeeeee;
    }

    .tp-penenun-select option:not(:disabled) {
        color: #163f32;
    }

    .tp-penenun-notice {
        margin-top: 12px;
        padding: 12px 15px;
        border: 1px solid #dce5dd;
        border-radius: 10px;
        background: #f5f8f5;
        color: #526358;
        font-size: 12px;
        line-height: 1.6;
    }

    .tp-penenun-notice strong {
        color: #163f32;
    }
</style>

<div class="tp-page tp-create-page">

    <div class="tp-head">
        <div>
            <span class="tp-overline">
                PRODUKSI / TARGET BARU
            </span>

            <h1>Buat Target Produksi</h1>

            <p>
                Isi penugasan produk dan jumlah yang
                harus diselesaikan penenun.
            </p>
        </div>

        <a class="tp-button tp-secondary"
           href="{{ route('admin.target-produksi') }}">
            ← Kembali ke Daftar
        </a>
    </div>

    @if ($errors->any())
        <div class="tp-alert tp-danger" role="alert">
            <strong>Periksa data berikut:</strong>

            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="tp-panel tp-form-panel">

        <div class="tp-form-heading">
            <div>
                <h2>Informasi Penugasan</h2>

                <p>
                    Setelah disimpan, target akan tersedia
                    untuk akun penenun yang dipilih.
                </p>
            </div>
        </div>

        <form
            action="{{ route('admin.target-produksi.store') }}"
            method="POST"
            autocomplete="off"
        >
            @csrf

            <div class="tp-form-grid">

                {{-- PILIH PRODUK --}}
                <label>
                    Produk

                    <select name="produk_id" required>
                        <option value="">Pilih produk</option>

                        @foreach ($produk as $p)
                            <option
                                value="{{ $p->id }}"
                                @selected(old('produk_id') == $p->id)
                            >
                                {{ $p->nama_produk }}
                            </option>
                        @endforeach
                    </select>
                </label>

                {{-- PILIH PENENUN --}}
                <label>
                    Penenun

                    <select
                        name="penenun_id"
                        id="penenun_id"
                        class="tp-penenun-select"
                        required
                    >
                        <option value="">
                            Pilih penenun
                        </option>

                        @foreach ($penenun as $p)

                            @php
                                $sedangBekerja =
                                    (bool) ($p->sedang_bekerja ?? false);
                            @endphp

                            <option
                                value="{{ $p->id }}"
                                @disabled($sedangBekerja)
                                @selected(
                                    old('penenun_id') == $p->id
                                    && !$sedangBekerja
                                )
                            >
                                {{ $p->nama }}
                                @if ($sedangBekerja)
                                    — Sedang Bekerja (Belum Selesai)
                                @else
                                    — Tersedia
                                @endif
                            </option>

                        @endforeach
                    </select>

                    <small class="tp-penenun-help">
                        Penenun yang sedang mengerjakan target
                        tidak dapat menerima penugasan baru.
                    </small>
                </label>

                {{-- JUMLAH TARGET --}}
                <label>
                    Jumlah Target (pcs)

                    <input
                        name="jumlah_target"
                        type="number"
                        min="1"
                        value="{{ old('jumlah_target') }}"
                        required
                    >
                </label>

                {{-- TANGGAL MULAI --}}
                <label>
                    Tanggal Mulai

                    <input
                        name="tanggal_mulai"
                        type="date"
                        value="{{ old('tanggal_mulai') }}"
                        required
                    >
                </label>

                {{-- BATAS WAKTU --}}
                <label>
                    Batas Waktu

                    <input
                        name="tanggal_deadline"
                        type="date"
                        value="{{ old('tanggal_deadline') }}"
                    >
                </label>

            </div>

            <div class="tp-form-actions">

                <button
                    type="submit"
                    class="tp-button tp-primary"
                >
                    Simpan Target
                </button>

                <a
                    href="{{ route('admin.target-produksi') }}"
                    class="tp-button tp-secondary"
                >
                    Batal
                </a>

            </div>
        </form>
    </section>
</div>

@endsection
