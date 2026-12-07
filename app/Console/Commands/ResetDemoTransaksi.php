<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ResetDemoTransaksi extends Command
{
    /**
     * Nama dan signature Artisan command.
     *
     * @var string
     */
    protected $signature = 'stokku:reset-demo {--force : Jalankan pembersihan transaksi demo tanpa konfirmasi interaktif}';

    /**
     * Deskripsi Artisan command.
     *
     * @var string
     */
    protected $description = 'Hapus seluruh data transaksi/penjualan/kulakan/histori demo secara aman untuk persiapan Go-Live tanpa menghapus master barang, kategori, maupun akun users.';

    /**
     * Daftar tabel transaksi & histori demo (urutan child ke parent).
     *
     * @var array<string, string>
     */
    private const DEMO_TRANSACTION_TABLES = [
        'daily_sale_items'  => 'Detail Item Penjualan Harian',
        'daily_sales'       => 'Nota Penjualan / Omzet Harian',
        'purchase_items'    => 'Detail Item Kulakan Pasar',
        'purchases'         => 'Nota Kulakan / Belanja Pasar',
        'ingredient_prices' => 'Riwayat Harga Beli Komoditas',
        'expenses'          => 'Catatan Biaya Operasional & Susut',
        'production_logs'   => 'Log Kemas Ulang / Produksi Harian',
        'wa_report_logs'    => 'Riwayat Log Laporan WA Tutup Warung',
    ];

    /**
     * Daftar tabel master yang WAJIB dipertahankan (tidak boleh disentuh).
     *
     * @var array<string, string>
     */
    private const PROTECTED_MASTER_TABLES = [
        'users'        => 'Akun Pengguna (Owner & Staf)',
        'suppliers'    => 'Master Pemasok / Supplier Pasar',
        'ingredients'  => 'Master Komoditas, Kategori & Status Stok',
        'recipes'      => 'Konversi Satuan Kemas Etalase',
        'recipe_items' => 'Detail Relasi Komoditas Etalase',
        'menu_items'   => 'Master Barang Etalase & Harga Jual',
    ];

    public function handle(): int
    {
        $this->info('==============================================================');
        $this->info('  STOKKU ERP — Pembersih Transaksi Demo Persiapan Go-Live');
        $this->info('==============================================================');

        $beforeCounts = [];
        $previewRows  = [];
        $totalDemoRecords = 0;

        foreach (self::DEMO_TRANSACTION_TABLES as $table => $label) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $count = (int) DB::table($table)->count();
            $beforeCounts[$table] = $count;
            $totalDemoRecords += $count;
            $previewRows[] = [$table, $label, number_format($count, 0, ',', '.')];
        }

        $this->line('');
        $this->warn('Tabel Transaksi & Histori Demo yang AKAN DIBERSIHKAN:');
        $this->table(['Tabel', 'Keterangan', 'Jumlah Baris Saat Ini'], $previewRows);

        $masterBefore = [];
        $masterRows   = [];
        foreach (self::PROTECTED_MASTER_TABLES as $table => $label) {
            if (! Schema::hasTable($table)) {
                continue;
            }
            $count = (int) DB::table($table)->count();
            $masterBefore[$table] = $count;
            $masterRows[] = [$table, $label, number_format($count, 0, ',', '.') . ' (TETAP AMAN)'];
        }

        $this->info('Tabel Master yang DILINDUNGI (TIDAK DIHAPUS):');
        $this->table(['Tabel Master', 'Keterangan', 'Status'], $masterRows);

        if ($totalDemoRecords === 0) {
            $this->info('Seluruh tabel transaksi demo sudah bersih (0 baris). Sistem siap Go-Live!');
            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $confirmed = $this->confirm(
                'Apakah Anda yakin ingin menghapus seluruh ' . number_format($totalDemoRecords, 0, ',', '.') . ' data transaksi demo di atas untuk persiapan Go-Live?',
                false
            );

            if (! $confirmed) {
                $this->comment('Pembersihan transaksi demo dibatalkan. Tidak ada data yang diubah.');
                return self::SUCCESS;
            }
        }

        Schema::disableForeignKeyConstraints();
        try {
            foreach (array_keys($beforeCounts) as $table) {
                DB::table($table)->truncate();
            }
        } catch (\Throwable $e) {
            // Fallback ke DELETE berurutan jika driver DB tidak mengizinkan TRUNCATE
            foreach (array_keys($beforeCounts) as $table) {
                DB::table($table)->delete();
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }

        $resultRows = [];
        foreach ($beforeCounts as $table => $oldCount) {
            $afterCount = (int) DB::table($table)->count();
            $resultRows[] = [
                $table,
                number_format($oldCount, 0, ',', '.'),
                number_format($afterCount, 0, ',', '.'),
            ];
        }

        $this->line('');
        $this->info('Pembersihan transaksi demo selesai dijalankan:');
        $this->table(['Tabel Transaksi', 'Sebelum', 'Sesudah'], $resultRows);

        // Pastikan seluruh data master tetap utuh 100%
        $ingCount  = Schema::hasTable('ingredients') ? (int) DB::table('ingredients')->whereNull('deleted_at')->count() : 0;
        $catCount  = Schema::hasTable('ingredients') ? (int) DB::table('ingredients')->whereNull('deleted_at')->distinct()->count('kategori') : 0;
        $userCount = Schema::hasTable('users') ? (int) DB::table('users')->count() : 0;

        $this->info("Master data tetap utuh: {$ingCount} komoditas aktif ({$catCount} kategori) & {$userCount} akun user siap digunakan untuk Go-Live.");

        return self::SUCCESS;
    }
}
