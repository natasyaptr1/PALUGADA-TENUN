<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TargetProduksi;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        // ==========================================
        // 1. JUMLAH PESANAN
        // ==========================================
        $jumlahPesanan = Pesanan::count();

        // ==========================================
        // 2. PERHITUNGAN PEMASUKAN - FIRJA
        // ==========================================
        // Hanya menghitung pembayaran berhasil
        // dari pesanan yang berstatus selesai.

        $queryPemasukan = fn () => Pembayaran::query()
            ->where('status_pembayaran', 'berhasil')
            ->whereHas('pesanan', function ($query) {
                $query->where('status_pesanan', 'selesai');
            });

        // Total pemasukan bulan ini
        $pemasukanBulanIni = (float) $queryPemasukan()
            ->whereYear('tanggal_bayar', now()->year)
            ->whereMonth('tanggal_bayar', now()->month)
            ->sum('jumlah_bayar');

        // Total pemasukan tahun ini
        $pemasukanTahunIni = (float) $queryPemasukan()
            ->whereYear('tanggal_bayar', now()->year)
            ->sum('jumlah_bayar');

        // ==========================================
        // 3. DATA PEMASUKAN BULANAN UNTUK TASYA
        // ==========================================
        // Menampilkan data 12 bulan terakhir,
        // termasuk bulan dengan pemasukan Rp0.

        $awalPeriode = now()
            ->startOfMonth()
            ->subMonths(11);

        $akhirPeriode = now()->endOfMonth();

        $pembayaranPeriode = $queryPemasukan()
            ->whereBetween('tanggal_bayar', [
                $awalPeriode,
                $akhirPeriode,
            ])
            ->get(['tanggal_bayar', 'jumlah_bayar']);

        $totalPerBulan = $pembayaranPeriode
            ->groupBy(function ($pembayaran) {
                return \Illuminate\Support\Carbon::parse(
                    $pembayaran->tanggal_bayar
                )->format('Y-m');
            })
            ->map(function ($daftarPembayaran) {
                return (float) $daftarPembayaran
                    ->sum('jumlah_bayar');
            });

        $pemasukanBulanan = collect(range(0, 11))
            ->map(function ($index) use (
                $awalPeriode,
                $totalPerBulan
            ) {
                $bulan = $awalPeriode
                    ->copy()
                    ->addMonths($index);

                return [
                    'bulan' => $bulan->format('Y-m'),
                    'label' => $bulan->translatedFormat('M Y'),
                    'total' => (float) $totalPerBulan->get(
                        $bulan->format('Y-m'),
                        0
                    ),
                ];
            })
            ->values()
            ->all();

        // ==========================================
        // 4. TARGET PRODUKSI
        // ==========================================
        $targetBelumSelesai = TargetProduksi::where(
            'status',
            'berjalan'
        )->count();

        // ==========================================
        // 5. STOK MENIPIS
        // ==========================================
        $stokMenipis = Produk::query()
            ->where('status', 'aktif')
            ->where(function ($query) {
                $query->whereDoesntHave('stok')
                    ->orWhereHas('stok', function ($stok) {
                        $stok->where('jumlah_stok', '<=', 3);
                    });
            })
            ->count();

        // ==========================================
        // 6. JUMLAH PENENUN AKTIF
        // ==========================================
        $jumlahPenenunAktif = Pengguna::where(
            'peran',
            'penenun'
        )
            ->where('status', 'aktif')
            ->count();

        // ==========================================
        // 7. PESANAN TERBARU
        // ==========================================
        $pesananTerbaru = Pesanan::query()
            ->latest('tanggal_pesanan')
            ->take(5)
            ->get();

        // ==========================================
        // 8. KIRIM DATA KE DASHBOARD
        // ==========================================
        return view('admin.beranda', compact(
            'jumlahPesanan',
            'pemasukanBulanIni',
            'pemasukanTahunIni',
            'pemasukanBulanan',
            'targetBelumSelesai',
            'stokMenipis',
            'jumlahPenenunAktif',
            'pesananTerbaru'
        ));
    }
}
