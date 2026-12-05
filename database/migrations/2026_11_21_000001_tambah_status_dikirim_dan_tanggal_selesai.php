<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        DB::statement("ALTER TABLE pesanan MODIFY status_pesanan ENUM('menunggu_pembayaran','dibayar','diproses','dikirim','selesai','batal') NOT NULL DEFAULT 'menunggu_pembayaran'");
        Schema::table('pesanan', function (Blueprint $table) {
            $table->timestamp('tanggal_selesai')->nullable()->after('status_pesanan');
        });
        // Data lama berstatus selesai menggunakan updated_at sebagai pendekatan awal.
        DB::table('pesanan')->where('status_pesanan', 'selesai')->whereNull('tanggal_selesai')
            ->update(['tanggal_selesai' => DB::raw('updated_at')]);
    }
    public function down(): void {
        // Jangan hilangkan nilai 'dikirim' saat rollback: ubah dulu menjadi 'diproses'.
        DB::table('pesanan')->where('status_pesanan', 'dikirim')->update(['status_pesanan' => 'diproses']);
        Schema::table('pesanan', fn (Blueprint $table) => $table->dropColumn('tanggal_selesai'));
        DB::statement("ALTER TABLE pesanan MODIFY status_pesanan ENUM('menunggu_pembayaran','dibayar','diproses','selesai','batal') NOT NULL DEFAULT 'menunggu_pembayaran'");
    }
};
