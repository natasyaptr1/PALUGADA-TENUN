<?php

namespace App\Services;

use App\Models\Pengguna;
use App\Models\Produk;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RekomendasiProdukService
{
    /**
     * Produk aktif yang layak direkomendasikan.
     */
    private function produkLayak(): Collection
    {
        return Produk::query()
            ->with('stok')
            ->where('status', 'aktif')
            ->where('harga', '>', 0)
            ->where('kode_produk', 'not like', 'AES1:%')
            ->where('nama_produk', 'not like', 'AES1:%')
            ->where('jenis', 'not like', 'AES1:%')
            ->where(function ($query) {
                $query->whereNull('motif')
                    ->orWhere('motif', 'not like', 'AES1:%');
            })
            ->where(function ($query) {
                $query->whereNull('warna')
                    ->orWhere('warna', 'not like', 'AES1:%');
            })
            ->where(function ($query) {
                $query->whereNull('material')
                    ->orWhere('material', 'not like', 'AES1:%');
            })
            ->get();
    }

    /**
     * Normalisasi kategori agar huruf besar/kecil
     * tidak memengaruhi pencocokan.
     */
    private function normalisasiKategori(?string $kategori): string
    {
        return mb_strtolower(
            trim((string) $kategori),
            'UTF-8'
        );
    }

    /**
     * Hitung penjualan produk berdasarkan
     * pembayaran berhasil.
     */
    private function jumlahTerjual(Collection $produk): Collection
    {
        if ($produk->isEmpty()) {
            return collect();
        }

        return DB::table('detail_pesanan as dp')
            ->select('dp.produk_id')
            ->selectRaw('SUM(dp.jumlah) AS total_terjual')
            ->whereIn(
                'dp.produk_id',
                $produk->pluck('id')->all()
            )
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('pesanan as ps')
                    ->whereColumn('ps.id', 'dp.pesanan_id')
                    ->whereNotIn('ps.status_pesanan', [
                        'batal',
                        'dibatalkan',
                    ]);
            })
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('pembayaran as pb')
                    ->whereColumn(
                        'pb.pesanan_id',
                        'dp.pesanan_id'
                    )
                    ->where(
                        'pb.status_pembayaran',
                        'berhasil'
                    );
            })
            ->groupBy('dp.produk_id')
            ->pluck('total_terjual', 'produk_id');
    }

    /**
     * Ambil kategori yang paling sering dibeli
     * berdasarkan transaksi berhasil.
     */
    private function kategoriSeringDibeli(
        Pengguna $pengguna
    ): ?string {

        $riwayat = DB::table('detail_pesanan as dp')
            ->join(
                'pesanan as ps',
                'ps.id',
                '=',
                'dp.pesanan_id'
            )
            ->join(
                'produk as pr',
                'pr.id',
                '=',
                'dp.produk_id'
            )
            ->select('pr.jenis')
            ->selectRaw('SUM(dp.jumlah) AS total_dibeli')
            ->where('ps.pembeli_id', $pengguna->id)
            ->whereNotIn('ps.status_pesanan', [
                'batal',
                'dibatalkan',
            ])
            ->whereNotNull('pr.jenis')
            ->where('pr.jenis', '!=', '')
            ->where('pr.jenis', 'not like', 'AES1:%')
            ->whereExists(function ($query) {
                $query->selectRaw('1')
                    ->from('pembayaran as pb')
                    ->whereColumn(
                        'pb.pesanan_id',
                        'ps.id'
                    )
                    ->where(
                        'pb.status_pembayaran',
                        'berhasil'
                    );
            })
            ->groupBy('pr.jenis')
            ->orderByDesc('total_dibeli')
            ->orderBy('pr.jenis')
            ->first();

        return $riwayat?->jenis;
    }

    /**
     * Rekomendasi personal:
     *
     * - Pelanggan baru: kategori favorit.
     * - Pelanggan lama: kategori favorit dan
     *   kategori paling sering dibeli.
     * - Urutkan berdasarkan jumlah terjual.
     * - Jika belum pernah terjual, produk tetap
     *   dapat direkomendasikan berdasarkan terbaru.
     */
    public function rekomendasiUntuk(
        Pengguna $pengguna,
        int $limit = 4
    ): Collection {

        if ($limit <= 0) {
            return collect();
        }

        // ==========================================
        // 1. AMBIL KATEGORI FAVORIT
        // ==========================================

        $kategoriFavorit = $pengguna->preferensi()
            ->pluck('kategori')
            ->map(
                fn ($kategori) =>
                    $this->normalisasiKategori($kategori)
            )
            ->filter()
            ->unique()
            ->values();

        // ==========================================
        // 2. CEK KATEGORI YANG SERING DIBELI
        // ==========================================

        $kategoriRiwayat = $this->kategoriSeringDibeli(
            $pengguna
        );

        if ($kategoriRiwayat !== null) {
            $kategoriFavorit->push(
                $this->normalisasiKategori($kategoriRiwayat)
            );
        }

        // ==========================================
        // 3. GABUNGKAN KATEGORI
        // ==========================================

        $kategoriRekomendasi = $kategoriFavorit
            ->filter()
            ->unique()
            ->values()
            ->all();

        if (empty($kategoriRekomendasi)) {
            return collect();
        }

        // ==========================================
        // 4. FILTER SESUAI KATEGORI
        // ==========================================

        $produk = $this->produkLayak()
            ->filter(function ($item) use ($kategoriRekomendasi) {

                $kategoriProduk = $this->normalisasiKategori(
                    $item->jenis
                );

                return in_array(
                    $kategoriProduk,
                    $kategoriRekomendasi,
                    true
                );
            })
            ->values();

        if ($produk->isEmpty()) {
            return collect();
        }

        // ==========================================
        // 5. AMBIL DATA PENJUALAN
        // ==========================================

        $penjualan = $this->jumlahTerjual($produk);

        // ==========================================
        // 6. URUTKAN PRODUK
        // ==========================================
        //
        // Produk terlaris ditempatkan lebih dahulu.
        //
        // Produk yang belum terjual tetap masuk
        // dengan nilai penjualan 0.
        //
        // Jika jumlah penjualan sama, urutkan
        // berdasarkan tanggal produk terbaru.
        //

        return $produk
            ->sort(function ($a, $b) use ($penjualan) {

                $terjualA = (int) (
                    $penjualan[$a->id] ?? 0
                );

                $terjualB = (int) (
                    $penjualan[$b->id] ?? 0
                );

                $bandingPenjualan = $terjualB <=> $terjualA;

                if ($bandingPenjualan !== 0) {
                    return $bandingPenjualan;
                }

                $tanggalA = $a->created_at?->timestamp ?? 0;
                $tanggalB = $b->created_at?->timestamp ?? 0;

                return ($tanggalB <=> $tanggalA)
                    ?: ($b->id <=> $a->id);
            })
            ->take($limit)
            ->values();
    }

    /**
     * Produk terlaris seluruh toko.
     *
     * Bagian ini tetap hanya menampilkan
     * produk yang memiliki penjualan berhasil.
     */
    public function produkTerlaris(
        int $limit = 4
    ): Collection {

        if ($limit <= 0) {
            return collect();
        }

        $produk = $this->produkLayak();

        if ($produk->isEmpty()) {
            return collect();
        }

        $penjualan = $this->jumlahTerjual($produk);

        return $produk
            ->filter(
                fn ($item) =>
                    (int) ($penjualan[$item->id] ?? 0) > 0
            )
            ->sort(function ($a, $b) use ($penjualan) {

                $terjualA = (int) (
                    $penjualan[$a->id] ?? 0
                );

                $terjualB = (int) (
                    $penjualan[$b->id] ?? 0
                );

                return ($terjualB <=> $terjualA)
                    ?: ($a->id <=> $b->id);
            })
            ->take($limit)
            ->values();
    }
}
