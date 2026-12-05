@php
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\Facades\Schema;

    /*
    |----------------------------------------
    | GRAFIK PRODUK TERLARIS
    | Hanya pesanan selesai dan pembayaran berhasil
    |----------------------------------------
    */

    $produkTerlaris = DB::table('detail_pesanan as dp')
        ->join('pesanan as ps', 'ps.id', '=', 'dp.pesanan_id')
        ->join('produk as p', 'p.id', '=', 'dp.produk_id')
        ->where('ps.status_pesanan', 'selesai')
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('pembayaran as pb')
                ->whereColumn('pb.pesanan_id', 'ps.id')
                ->where('pb.status_pembayaran', 'berhasil');
        })
        ->select(
            'p.nama_produk',
            DB::raw('SUM(dp.jumlah) AS total_terjual')
        )
        ->groupBy('p.id', 'p.nama_produk')
        ->orderByDesc('total_terjual')
        ->limit(5)
        ->get();

    /*
    |----------------------------------------
    | GRAFIK PEMASUKAN 12 BULAN
    |----------------------------------------
    */

    $awalPeriode = now()->startOfMonth()->subMonths(11);
    $akhirPeriode = now()->endOfMonth();

    // Mendukung database lama dan migration baru.
    $kolomTanggal = Schema::hasColumn('pesanan', 'tanggal_selesai')
        ? 'COALESCE(ps.tanggal_selesai, ps.updated_at)'
        : 'ps.updated_at';

    $pemasukanBulanan = DB::table('pesanan as ps')
        ->where('ps.status_pesanan', 'selesai')
        ->whereExists(function ($query) {
            $query->selectRaw('1')
                ->from('pembayaran as pb')
                ->whereColumn('pb.pesanan_id', 'ps.id')
                ->where('pb.status_pembayaran', 'berhasil');
        })
        ->whereRaw(
            "$kolomTanggal BETWEEN ? AND ?",
            [
                $awalPeriode->toDateTimeString(),
                $akhirPeriode->toDateTimeString()
            ]
        )
        ->selectRaw("
            DATE_FORMAT($kolomTanggal, '%Y-%m') AS bulan,
            SUM(ps.total) AS pemasukan
        ")
        ->groupByRaw("DATE_FORMAT($kolomTanggal, '%Y-%m')")
        ->pluck('pemasukan', 'bulan');

    $labelBulan = [];
    $dataPemasukan = [];

    for ($i = 0; $i < 12; $i++) {
        $tanggal = $awalPeriode->copy()->addMonths($i);
        $kunci = $tanggal->format('Y-m');

        $labelBulan[] = $tanggal->format('M Y');
        $dataPemasukan[] = (float) (
            $pemasukanBulanan[$kunci] ?? 0
        );
    }

    $labelProduk = $produkTerlaris
        ->pluck('nama_produk')
        ->values()
        ->all();

    $dataProduk = $produkTerlaris
        ->pluck('total_terjual')
        ->map(fn ($jumlah) => (int) $jumlah)
        ->values()
        ->all();
@endphp

<style>
    .ptt-dashboard-charts {
        margin-top: 30px;
        margin-bottom: 30px;
        font-family: 'DM Sans', sans-serif;
    }

    .ptt-dashboard-charts h2 {
        color: #163f32;
        font-size: 24px;
        font-weight: 700;
        margin: 0 0 6px;
    }

    .ptt-chart-subtitle {
        color: #718078;
        font-size: 14px;
        margin: 0 0 22px;
    }

    .ptt-chart-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 20px;
    }

    .ptt-chart-card {
        min-width: 0;
        background: #ffffff;
        border: 1px solid #e1e8e2;
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 5px 18px rgba(29, 60, 44, .04);
    }

    .ptt-chart-card h3 {
        color: #163f32;
        font-size: 17px;
        font-weight: 700;
        margin: 0 0 5px;
    }

    .ptt-chart-card p {
        color: #718078;
        font-size: 13px;
        margin: 0 0 22px;
    }

    .ptt-chart-canvas {
        position: relative;
        height: 310px;
        width: 100%;
    }

    .ptt-chart-empty {
        text-align: center;
        padding: 10px;
        color: #718078;
        font-size: 13px;
    }

    @media (max-width: 900px) {
        .ptt-chart-grid {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 600px) {
        .ptt-chart-card {
            padding: 16px;
        }

        .ptt-chart-canvas {
            height: 260px;
        }
    }
</style>

<section class="ptt-dashboard-charts">

    <h2>Analisis Penjualan dan Keuangan</h2>

    <p class="ptt-chart-subtitle">
        Ringkasan performa penjualan produk dan pemasukan
        Palugada Bandar.
    </p>

    <div class="ptt-chart-grid">

        {{-- GRAFIK PRODUK TERLARIS --}}
        <div class="ptt-chart-card">

            <h3>Produk Paling Banyak Terjual</h3>

            <p>
                Lima produk berdasarkan jumlah unit
                dari pesanan yang selesai.
            </p>

            <div class="ptt-chart-canvas">
                <canvas id="pttGrafikProduk"></canvas>
            </div>

            @if ($produkTerlaris->isEmpty())
                <p class="ptt-chart-empty">
                    Belum ada produk dari pesanan selesai.
                </p>
            @endif

        </div>

        {{-- GRAFIK KEUANGAN --}}
        <div class="ptt-chart-card">

            <h3>Pemasukan Keuangan Bulanan</h3>

            <p>
                Pemasukan dari pesanan selesai
                selama 12 bulan terakhir.
            </p>

            <div class="ptt-chart-canvas">
                <canvas id="pttGrafikKeuangan"></canvas>
            </div>

            @if (array_sum($dataPemasukan) == 0)
                <p class="ptt-chart-empty">
                    Belum ada pemasukan dari pesanan selesai
                    pada periode ini.
                </p>
            @endif

        </div>

    </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>

<script>
(function () {
    if (typeof Chart === 'undefined') {
        console.error('Chart.js gagal dimuat.');
        return;
    }

    const labelProduk = @json($labelProduk);
    const dataProduk = @json($dataProduk);

    const labelBulan = @json($labelBulan);
    const dataPemasukan = @json($dataPemasukan);

    const formatRupiah = (nilai) =>
        'Rp ' + Number(nilai).toLocaleString('id-ID');

    const elemenProduk = document.getElementById('pttGrafikProduk');

    if (elemenProduk) {
        new Chart(elemenProduk, {
            type: 'bar',
            data: {
                labels: labelProduk,
                datasets: [{
                    label: 'Unit Terjual',
                    data: dataProduk,
                    backgroundColor: '#2e7252',
                    borderRadius: 7,
                    maxBarThickness: 48
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            precision: 0
                        }
                    },
                    x: {
                        ticks: {
                            maxRotation: 40,
                            minRotation: 0
                        }
                    }
                }
            }
        });
    }

    const elemenKeuangan =
        document.getElementById('pttGrafikKeuangan');

    if (elemenKeuangan) {
        new Chart(elemenKeuangan, {
            type: 'line',
            data: {
                labels: labelBulan,
                datasets: [{
                    label: 'Pemasukan',
                    data: dataPemasukan,
                    borderColor: '#163f32',
                    backgroundColor: 'rgba(22,63,50,0.10)',
                    fill: true,
                    tension: 0.3,
                    pointRadius: 4,
                    pointBackgroundColor: '#163f32',
                    borderWidth: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: (context) =>
                                formatRupiah(context.parsed.y)
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (nilai) =>
                                'Rp ' + Number(nilai)
                                    .toLocaleString('id-ID', {
                                        notation: 'compact'
                                    })
                        }
                    }
                }
            }
        });
    }
})();
</script>
