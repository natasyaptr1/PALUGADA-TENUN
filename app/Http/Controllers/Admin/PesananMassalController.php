<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pesanan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananMassalController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pesanan_ids' => ['required', 'array', 'min:1'],
            'pesanan_ids.*' => [
                'required',
                'integer',
                'distinct',
                'exists:pesanan,id',
            ],
            'status_baru' => [
                'required',
                'in:diproses,dikirim,selesai,proses,kirim',
            ],
        ]);

        $statusBaru = match ($data['status_baru']) {
            'proses', 'diproses' => 'diproses',
            'kirim', 'dikirim' => 'dikirim',
            'selesai' => 'selesai',
        };

        $statusAsal = match ($statusBaru) {
            'diproses' => 'dibayar',
            'dikirim' => 'diproses',
            'selesai' => 'dikirim',
        };

        $jumlah = DB::transaction(function () use (
            $data,
            $statusAsal,
            $statusBaru
        ) {
            $pesanan = Pesanan::query()
                ->whereIn('id', $data['pesanan_ids'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($pesanan->count() !== count($data['pesanan_ids'])) {
                throw ValidationException::withMessages([
                    'pesanan_ids' => 'Ada pesanan yang tidak ditemukan.',
                ]);
            }

            foreach ($pesanan as $item) {
                if ($item->status_pesanan !== $statusAsal) {
                    throw ValidationException::withMessages([
                        'pesanan_ids' =>
                            'Pilih pesanan dengan status yang sama '
                            . 'dan sesuai alur perubahan.',
                    ]);
                }

                $sudahDibayar = $item->pembayaran()
                    ->where('status_pembayaran', 'berhasil')
                    ->exists();

                if (!$sudahDibayar) {
                    throw ValidationException::withMessages([
                        'pesanan_ids' =>
                            'Terdapat pesanan yang belum berhasil dibayar.',
                    ]);
                }
            }

            foreach ($pesanan as $item) {
                $item->status_pesanan = $statusBaru;

                if ($statusBaru === 'selesai') {
                    $item->tanggal_selesai = now();
                }

                $item->save();
            }

            return $pesanan->count();
        });

        return back()->with(
            'success',
            "$jumlah pesanan berhasil diperbarui menjadi $statusBaru."
        );
    }
}
