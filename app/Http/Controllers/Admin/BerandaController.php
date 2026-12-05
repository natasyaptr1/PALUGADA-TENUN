<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TargetProduksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class BerandaController extends Controller
{
    public function __invoke(): View
    {
        $jumlahPesanan = Pesanan::count();
        $pesananSelesai = Pesanan::query()->where('status_pesanan', 'selesai')
            ->whereHas('pembayaran', fn ($q) => $q->where('status_pembayaran', 'berhasil'));
        $pemasukanBulanIni = (float) (clone $pesananSelesai)
            ->whereYear('tanggal_selesai', now()->year)->whereMonth('tanggal_selesai', now()->month)->sum('total');
        $pemasukanTahunIni = (float) (clone $pesananSelesai)
            ->whereYear('tanggal_selesai', now()->year)->sum('total');

        $awal = now()->startOfMonth()->subMonths(11);
        $pendapatan = (clone $pesananSelesai)
            ->where('tanggal_selesai', '>=', $awal)
            ->selectRaw("DATE_FORMAT(tanggal_selesai, '%Y-%m') AS bulan, SUM(total) AS pemasukan")
            ->groupBy('bulan')->pluck('pemasukan', 'bulan');
        $grafikKeuangan = collect(range(0, 11))->map(function ($i) use ($awal, $pendapatan) {
            $bulan = $awal->copy()->addMonths($i);
            return ['label' => $bulan->translatedFormat('M Y'), 'nilai' => (float) ($pendapatan[$bulan->format('Y-m')] ?? 0)];
        })->values()->all();

        $grafikProduk = DB::table('detail_pesanan AS d')
            ->join('pesanan AS p', 'p.id', '=', 'd.pesanan_id')
            ->join('produk AS pr', 'pr.id', '=', 'd.produk_id')
            ->where('p.status_pesanan', 'selesai')
            ->whereExists(function ($q) {
                $q->selectRaw('1')->from('pembayaran AS pb')
                    ->whereColumn('pb.pesanan_id', 'p.id')
                    ->where('pb.status_pembayaran', 'berhasil');
            })
            ->select('pr.nama_produk')->selectRaw('SUM(d.jumlah) AS jumlah')
            ->groupBy('pr.id', 'pr.nama_produk')->orderByDesc('jumlah')->limit(5)->get();

        $targetBelumSelesai = TargetProduksi::where('status', 'berjalan')->count();
        $stokMenipis = Produk::query()->where('status', 'aktif')
            ->where(function ($q) { $q->whereDoesntHave('stok')->orWhereHas('stok', fn ($s) => $s->where('jumlah_stok', '<=', 3)); })->count();
        $jumlahPenenunAktif = Pengguna::where('peran', 'penenun')->where('status', 'aktif')->count();
        $pesananTerbaru = Pesanan::query()->latest('tanggal_pesanan')->take(5)->get();
        return view('admin.beranda', compact('jumlahPesanan','pemasukanBulanIni','pemasukanTahunIni',
            'targetBelumSelesai','stokMenipis','jumlahPenenunAktif','pesananTerbaru','grafikKeuangan','grafikProduk'));
    }
}
