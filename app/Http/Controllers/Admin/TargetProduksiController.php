<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengguna;
use App\Models\Produk;
use App\Models\TargetProduksi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TargetProduksiController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | DAFTAR PENENUN DAN STATUS PEKERJAAN
    |--------------------------------------------------------------------------
    */

    private function penenunDenganStatus()
    {
        $penenunSibuk = TargetProduksi::query()
            ->where('status', 'berjalan')
            ->pluck('penenun_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $penenun = Pengguna::query()
            ->where('peran', 'penenun')
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        foreach ($penenun as $orang) {
            $orang->sedang_bekerja = in_array(
                (int) $orang->id,
                $penenunSibuk,
                true
            );
        }

        return $penenun;
    }

    /*
    |--------------------------------------------------------------------------
    | DAFTAR TARGET PRODUKSI
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $pencarian = trim(
            (string) $request->query('cari', '')
        );

        $status = (string) $request->query('status', '');

        $query = TargetProduksi::with([
            'produk',
            'penenun'
        ])->withSum(
            'hasilProduksi',
            'jumlah_selesai'
        );

        if ($pencarian !== '') {
            $query->where(function ($q) use ($pencarian) {
                $q->whereHas('produk', function ($p) use ($pencarian) {
                    $p->where(
                        'nama_produk',
                        'like',
                        '%' . $pencarian . '%'
                    )->orWhere(
                        'kode_produk',
                        'like',
                        '%' . $pencarian . '%'
                    );
                })
                ->orWhereHas('penenun', function ($p) use ($pencarian) {
                    $p->where(
                        'nama',
                        'like',
                        '%' . $pencarian . '%'
                    );
                });
            });
        }

        if (in_array(
            $status,
            ['berjalan', 'selesai', 'dibatalkan'],
            true
        )) {
            $query->where('status', $status);
        }

        $targets = $query
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        $produk = Produk::where('status', 'aktif')
            ->orderBy('nama_produk')
            ->get();

        $penenun = $this->penenunDenganStatus();

        return view(
            'admin.target_produksi.index',
            compact(
                'targets',
                'produk',
                'penenun',
                'pencarian',
                'status'
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | HALAMAN TAMBAH TARGET
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        $produk = Produk::where('status', 'aktif')
            ->orderBy('nama_produk')
            ->get();

        $penenun = $this->penenunDenganStatus();

        return view(
            'admin.target_produksi.create',
            compact('produk', 'penenun')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DETAIL TARGET PRODUKSI
    |--------------------------------------------------------------------------
    */

    public function show(TargetProduksi $target): View
    {
        $target->load([
            'produk',
            'penenun',
            'hasilProduksi' => fn ($q) =>
                $q->latest('tanggal_input')
        ]);

        $selesai = (int) $target
            ->hasilProduksi
            ->sum('jumlah_selesai');

        $persen = (int) (
            $target->jumlah_target > 0
                ? min(
                    100,
                    round(
                        100 * $selesai / $target->jumlah_target
                    )
                )
                : 0
        );

        return view(
            'admin.target_produksi.show',
            compact('target', 'selesai', 'persen')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SIMPAN TARGET PRODUKSI
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'produk_id' => [
                'required',
                'exists:produk,id'
            ],

            'penenun_id' => [
                'required',
                'exists:pengguna,id'
            ],

            'jumlah_target' => [
                'required',
                'integer',
                'min:1'
            ],

            'tanggal_mulai' => [
                'required',
                'date'
            ],

            'tanggal_deadline' => [
                'nullable',
                'date',
                'after_or_equal:tanggal_mulai'
            ],
        ]);

        if (!Produk::whereKey($data['produk_id'])
            ->where('status', 'aktif')
            ->exists()) {

            return back()
                ->withErrors([
                    'produk_id' =>
                        'Pilih produk yang masih aktif.'
                ])
                ->withInput();
        }

        DB::transaction(function () use ($data) {

            /*
             * Lock akun penenun agar dua permintaan
             * bersamaan tidak membuat target ganda.
             */

            $penenun = Pengguna::query()
                ->whereKey($data['penenun_id'])
                ->where('peran', 'penenun')
                ->where('status', 'aktif')
                ->lockForUpdate()
                ->first();

            if (!$penenun) {
                throw ValidationException::withMessages([
                    'penenun_id' =>
                        'Pilih akun penenun yang aktif.'
                ]);
            }

            /*
             * Tolak jika masih ada target berjalan.
             */

            $masihBekerja = TargetProduksi::query()
                ->where('penenun_id', $penenun->id)
                ->where('status', 'berjalan')
                ->exists();

            if ($masihBekerja) {
                throw ValidationException::withMessages([
                    'penenun_id' =>
                        'Penenun ini masih memiliki pekerjaan ' .
                        'yang belum selesai. Pilih penenun lain ' .
                        'atau selesaikan target sebelumnya.'
                ]);
            }

            TargetProduksi::create([
                ...$data,
                'status' => 'berjalan'
            ]);

        }, 3);

        return redirect()
            ->route('admin.target-produksi')
            ->with(
                'success',
                'Target produksi berhasil dibuat.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | UBAH TARGET PRODUKSI
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        TargetProduksi $target
    ): RedirectResponse {

        if ($target->status !== 'berjalan') {
            return back()->with(
                'error',
                'Hanya target berjalan yang dapat diubah.'
            );
        }

        $data = $request->validate([
            'jumlah_target' => [
                'required',
                'integer',
                'min:1'
            ],

            'tanggal_deadline' => [
                'nullable',
                'date',
                'after_or_equal:' .
                    $target->tanggal_mulai->format('Y-m-d')
            ],
        ]);

        $selesai = (int) $target
            ->hasilProduksi()
            ->sum('jumlah_selesai');

        $jumlahTarget = (int) $data['jumlah_target'];

        if ($jumlahTarget < $selesai) {
            return back()
                ->withErrors([
                    'jumlah_target' =>
                        'Jumlah target tidak boleh lebih kecil ' .
                        'daripada hasil yang telah dicatat.'
                ])
                ->withInput();
        }

        $data['jumlah_target'] = $jumlahTarget;

        $data['status'] = $jumlahTarget === $selesai
            ? 'selesai'
            : 'berjalan';

        $target->update($data);

        return back()->with(
            'success',
            'Target produksi berhasil diperbarui.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BATALKAN TARGET
    |--------------------------------------------------------------------------
    */

    public function cancel(
        TargetProduksi $target
    ): RedirectResponse {

        if ($target->status !== 'berjalan') {
            return back()->with(
                'error',
                'Target ini tidak dapat dibatalkan.'
            );
        }

        if ($target->hasilProduksi()->exists()) {
            return back()->with(
                'error',
                'Target yang sudah memiliki hasil produksi ' .
                'tidak dapat dibatalkan.'
            );
        }

        $target->update([
            'status' => 'dibatalkan'
        ]);

        return back()->with(
            'success',
            'Target produksi dibatalkan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | HAPUS TARGET
    |--------------------------------------------------------------------------
    */

    public function destroy(
        TargetProduksi $target
    ): RedirectResponse {

        if ($target->hasilProduksi()->exists()) {
            return back()->with(
                'error',
                'Target yang sudah memiliki hasil produksi ' .
                'tidak dapat dihapus.'
            );
        }

        $target->delete();

        return redirect()
            ->route('admin.target-produksi')
            ->with(
                'success',
                'Target produksi dihapus.'
            );
    }
}
