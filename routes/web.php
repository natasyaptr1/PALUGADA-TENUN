<?php

use App\Http\Controllers\Admin\BerandaController;
use App\Http\Controllers\Admin\JenisProdukController;
use App\Http\Controllers\Admin\TargetProduksiController;
use App\Http\Controllers\Admin\StokController;
use App\Http\Controllers\Admin\PenenunController;
use App\Http\Controllers\Admin\ProdukController;
use App\Http\Controllers\AutentikasiController;
use App\Http\Controllers\Pembeli\AkunController;
use App\Models\Produk;
use Illuminate\Support\Facades\Route;

// =====================================================
// HALAMAN UTAMA DAN REKOMENDASI PRODUK - FIRJA
// =====================================================

Route::get('/', function () {
    if (auth()->check()) {
        return match (auth()->user()->peran) {
            'admin' => redirect()->route('admin.beranda'),
            'penenun' => redirect()->route('penenun.beranda'),
            default => redirect()->route('pembeli.katalog'),
        };
    }

    // 1. Ambil maksimal 3 produk terlaris
    // Hanya menghitung pesanan yang sudah selesai
    $produkTerlaris = Produk::query()
        ->with('stok')
        ->where('status', 'aktif')
        ->whereHas('detailPesanan.pesanan', function ($query) {
            $query->where('status_pesanan', 'selesai');
        })
        ->withSum([
            'detailPesanan as jumlah_terjual' => function ($query) {
                $query->whereHas('pesanan', function ($pesanan) {
                    $pesanan->where('status_pesanan', 'selesai');
                });
            }
        ], 'jumlah')
        ->orderByDesc('jumlah_terjual')
        ->orderByDesc('created_at')
        ->take(3)
        ->get();

    // 2. Ambil maksimal 3 produk terbaru
    // Produk terlaris tidak ditampilkan ulang
    $produkTerbaru = Produk::query()
        ->with('stok')
        ->where('status', 'aktif')
        ->whereNotIn('id', $produkTerlaris->pluck('id'))
        ->latest('created_at')
        ->take(3)
        ->get();

    // 3. Gabungkan produk terlaris dan terbaru
    $produkPilihan = $produkTerlaris
        ->concat($produkTerbaru);

    // 4. Jika rekomendasi belum mencapai 6 produk,
    // tambahkan produk terbaru lainnya sebagai fallback
    if ($produkPilihan->count() < 6) {
        $tambahanProduk = Produk::query()
            ->with('stok')
            ->where('status', 'aktif')
            ->whereNotIn('id', $produkPilihan->pluck('id'))
            ->latest('created_at')
            ->take(6 - $produkPilihan->count())
            ->get();

        $produkPilihan = $produkPilihan
            ->concat($tambahanProduk);
    }

    // Maksimal 6 produk rekomendasi
    $produkPilihan = $produkPilihan
        ->take(6)
        ->values();

    return view('pembeli.landing', compact('produkPilihan'));
})->name('landing');


// =====================================================
// KATALOG PRODUK
// =====================================================

Route::get('/katalog', function () {
    $cari = trim((string) request('cari'));
    $jenis = trim((string) request('jenis'));

    $daftarProduk = Produk::query()
        ->with('stok')
        ->where('status', 'aktif')
        ->when($cari, function ($query) use ($cari) {
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama_produk', 'like', "%{$cari}%")
                    ->orWhere('kode_produk', 'like', "%{$cari}%")
                    ->orWhere('jenis', 'like', "%{$cari}%")
                    ->orWhere('motif', 'like', "%{$cari}%")
                    ->orWhere('warna', 'like', "%{$cari}%");
            });
        })
        ->when(
            $jenis,
            fn ($query) => $query->where('jenis', $jenis)
        )
        ->latest()
        ->get();

    $jenisProduk = Produk::query()
        ->where('status', 'aktif')
        ->whereNotNull('jenis')
        ->where('jenis', '!=', '')
        ->select('jenis')
        ->distinct()
        ->orderBy('jenis')
        ->pluck('jenis');

    return view('pembeli.katalog', compact(
        'daftarProduk',
        'jenisProduk',
        'cari',
        'jenis'
    ));
})->name('pembeli.katalog');


// =====================================================
// AUTENTIKASI
// =====================================================

Route::middleware('guest')->group(function () {

    Route::get('/masuk', [
        AutentikasiController::class,
        'tampilMasuk'
    ])->name('masuk');

    Route::post('/masuk', [
        AutentikasiController::class,
        'masuk'
    ])->name('masuk.proses');

    Route::get('/login', function () {
        return redirect('/masuk');
    })->name('login');

    Route::get('/daftar', [
        AutentikasiController::class,
        'tampilDaftar'
    ])->name('daftar');

    Route::post('/daftar', [
        AutentikasiController::class,
        'daftar'
    ])->name('daftar.proses');
});

Route::post('/keluar', [
    AutentikasiController::class,
    'keluar'
])
    ->middleware('auth')
    ->name('keluar');


// =====================================================
// HALAMAN PEMBELI
// =====================================================

Route::middleware(['auth', 'peran:pembeli'])
    ->prefix('akun')
    ->name('pembeli.')
    ->group(function () {

        Route::get('/', [
            AkunController::class,
            'beranda'
        ])->name('akun');

        Route::get('/profil', [
            AkunController::class,
            'profil'
        ])->name('profil');

        Route::put('/profil', [
            AkunController::class,
            'perbaruiProfil'
        ])->name('profil.perbarui');

        Route::get('/pesanan', [
            AkunController::class,
            'pesanan'
        ])->name('pesanan');

        Route::get('/keranjang', [
            AkunController::class,
            'keranjang'
        ])->name('keranjang');
    });


// =====================================================
// HALAMAN ADMIN
// =====================================================

Route::middleware(['auth', 'peran:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard admin
        Route::get('/beranda', BerandaController::class)
            ->name('beranda');

        // Manajemen produk
        Route::resource('produk', ProdukController::class)
            ->except(['show']);

        Route::delete(
            'produk/{produk}/foto/{foto}',
            [ProdukController::class, 'destroyFoto']
        )->name('produk.foto.destroy');

        // Manajemen jenis produk
        Route::resource(
            'jenis-produk',
            JenisProdukController::class
        )
            ->parameters([
                'jenis-produk' => 'jenisProduk'
            ])
            ->except(['show']);

        Route::resource(
            'jenis_produk',
            JenisProdukController::class
        )
            ->parameters([
                'jenis_produk' => 'jenisProduk'
            ])
            ->names('jenis_produk')
            ->except(['show']);

        // Manajemen penenun
        Route::resource('penenun', PenenunController::class)
            ->except(['show']);

        // Monitoring stok
        Route::get('/stok', [
            StokController::class,
            'index'
        ])->name('stok');

        // Tambah target produksi
        Route::get('/target-produksi/create', [
            TargetProduksiController::class,
            'create'
        ])->name('target-produksi.create');

        // Daftar target produksi
        Route::get('/target-produksi', [
            TargetProduksiController::class,
            'index'
        ])->name('target-produksi');

        // Simpan target produksi
        Route::post('/target-produksi', [
            TargetProduksiController::class,
            'store'
        ])->name('target-produksi.store');

        // Detail target produksi
        Route::get('/target-produksi/{target}', [
            TargetProduksiController::class,
            'show'
        ])->name('target-produksi.show');

        // Ubah target produksi
        Route::put('/target-produksi/{target}', [
            TargetProduksiController::class,
            'update'
        ])->name('target-produksi.update');

        // Hapus target produksi
        Route::delete('/target-produksi/{target}', [
            TargetProduksiController::class,
            'destroy'
        ])->name('target-produksi.destroy');

        // Batalkan target produksi
        Route::patch('/target-produksi/{target}/batal', [
            TargetProduksiController::class,
            'cancel'
        ])->name('target-produksi.cancel');

        // Halaman pesanan
        Route::view('/pesanan', 'admin.placeholder', [
            'judul' => 'Pesanan',
            'deskripsi' => 'Pesanan pembeli akan tampil di sini setelah fitur pemesanan mulai digunakan.',
        ])->name('pesanan');

        // Halaman pembayaran
        Route::view('/pembayaran', 'admin.placeholder', [
            'judul' => 'Pembayaran',
            'deskripsi' => 'Transaksi pembayaran pembeli akan tampil di sini.',
        ])->name('pembayaran');

        // Halaman laporan
        Route::view('/laporan', 'admin.placeholder', [
            'judul' => 'Laporan',
            'deskripsi' => 'Ringkasan produksi, stok, penjualan, dan pembayaran akan tampil di sini ketika datanya tersedia.',
        ])->name('laporan');
    });


// =====================================================
// HALAMAN PENENUN
// =====================================================

Route::middleware(['auth', 'peran:penenun'])
    ->get('/penenun', fn () => view('penenun.beranda', [
        'pengguna' => auth()->user()->load('profilPenenun'),
    ]))
    ->name('penenun.beranda');
