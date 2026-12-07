<?php

namespace Database\Seeders;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Supplier;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seeder Transaksi Demo Realistis STOKKU ERP (Tahap 2)
 *
 * - Rentang tanggal : 1 November 2026 s.d. Hari Ini secara dinamis (Carbon::today()).
 * - Master komoditas: Menggunakan 96 komoditas aktif yang sudah ada tanpa menambah/mengubah master.
 * - Aman untuk SPK  : Tidak menyentuh current_stock, stock_status, is_fifo, maupun fifo_note pada ingredients/menu_items.
 * - Skala finansial :
 *     * Kulakan Pasar harian Rp 9.000.000 – Rp 11.500.000 (rata-rata ~Rp 10 jutaan/hari, akhir pekan lebih ramai).
 *     * Omzet Penjualan harian di atas kulakan dengan margin bersih konsisten 15% – 22%.
 */
class DemoTransaksiSeeder extends Seeder
{
    private const START_DATE = '2026-11-01';

    public function run(): void
    {
        mt_srand(20261206);

        $ingredients = Ingredient::with(['recipeItems.recipe.menuItem'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $menus = MenuItem::where('is_active', true)
            ->where('price_eceran', '>', 0)
            ->orderBy('id')
            ->get()
            ->keyBy('id');

        if ($ingredients->isEmpty() || $menus->isEmpty()) {
            $this->command?->error('Data master komoditas (ingredients / menu_items) kosong. Pastikan master barang sudah tersedia terlebih dahulu.');
            return;
        }

        $owner = User::whereIn('role', ['admin', 'owner'])->orderBy('id')->first() ?? User::orderBy('id')->first();
        $staff = User::where('role', 'gudang')->orderBy('id')->first() ?? $owner;

        if (! $owner) {
            $this->command?->error('Data akun user belum tersedia di tabel users.');
            return;
        }

        $suppliers = Supplier::where('is_active', true)->orderBy('id')->get();
        $supPasar  = $suppliers->get(0);
        $supGrosir = $suppliers->get(1) ?? $supPasar;
        $supTambahan = $suppliers->get(2) ?? $supGrosir;

        // Pemetaan komoditas ke menu etalase & kelompok supplier
        $pasarPool  = collect();
        $grosirPool = collect();
        $catalogMeta = [];

        foreach ($ingredients as $ing) {
            $ri   = $ing->recipeItems->first();
            $menu = $ri?->recipe?->menuItem ?? $menus->get($ing->id);
            $cost = (float) $ing->cost_per_unit;

            if ($cost <= 0) {
                continue;
            }

            $katLower = strtolower((string) $ing->kategori);
            $isPasarFresh = str_contains($katLower, 'sayur')
                || str_contains($katLower, 'buah')
                || str_contains($katLower, 'bumbu')
                || (int) $ing->perishability_score >= 3
                || ($supPasar && (int) $ing->supplier_id === (int) $supPasar->id);

            if ($isPasarFresh) {
                $pasarPool->push($ing);
            } else {
                $grosirPool->push($ing);
            }

            if ($menu && (float) $menu->price_eceran > 0) {
                $catalogMeta[$menu->id] = [
                    'menu'       => $menu,
                    'ingredient' => $ing,
                    'pop'        => max(1, min(5, (int) ($ing->popularity_score ?? 3))),
                    'perish'     => max(1, min(3, (int) ($ing->perishability_score ?? 2))),
                    'ratio'      => max(0.001, (float) ($ri?->quantity ?? 1.0)),
                ];
            }
        }

        if ($pasarPool->isEmpty()) {
            $pasarPool = $ingredients;
        }
        if ($grosirPool->isEmpty()) {
            $grosirPool = $ingredients;
        }

        // Bersihkan HANYA histori transaksi lama agar idempoten tanpa menyentuh master barang/user/stok
        $this->clearExistingDemoTransactions();

        $endDate    = Carbon::today();
        $endDateStr = $endDate->toDateString();
        $fixedStart = Carbon::parse(self::START_DATE)->startOfDay();
        $startDate  = $endDate->lt($fixedStart)
            ? $endDate->copy()->subMonthNoOverflow()->startOfMonth()
            : $fixedStart;

        $period = CarbonPeriod::create($startDate->toDateString(), $endDateStr);

        $priceBatch = [];
        $prodBatch  = [];
        $expBatch   = [];

        DB::beginTransaction();
        try {
            $dayIdx = 0;
            foreach ($period as $date) {
                /** @var Carbon $date */
                $dateStr = $date->toDateString();
                $dow     = $date->dayOfWeekIso; // 1 = Senin ... 7 = Minggu

                // 1. Target Kulakan Pasar harian (Rp 9.100.000 - Rp 11.250.000, rata-rata ~10 jutaan)
                $basePurchaseByDow = match ($dow) {
                    1 => 9880000,  // Senin: pengisian ulang awal pekan
                    2 => 9320000,  // Selasa
                    3 => 9220000,  // Rabu
                    4 => 9560000,  // Kamis
                    5 => 10280000, // Jumat: persiapan Jumat berkah & akhir pekan
                    6 => 10860000, // Sabtu: ramai belanja rumah tangga & katering
                    7 => 11060000, // Minggu: puncak keramaian pasar pagi
                };

                // Tren pertumbuhan organik lembut + variasi natural harian
                $growthOffset = min(260000, $dayIdx * 6500);
                $waveOffset   = (int) round(sin($dayIdx * 0.9) * 145000);
                $randomJitter = mt_rand(-125, 125) * 1000;

                $targetPurchase = max(9120000, min(11240000, $basePurchaseByDow + $growthOffset + $waveOffset + $randomJitter));

                // 2. Pengeluaran Operasional Harian (Rp 65.000 - Rp 125.000)
                // Total Pengeluaran (Purchase + Expense) tetap ketat di Rp 9.000.000 - Rp 11.500.000
                $opsCategories = [
                    ['cat' => 'Plastik & Kemasan',  'desc' => 'Plastik kresek ukuran besar/kecil, kantong kemas sayur & karet gelang'],
                    ['cat' => 'Es Batu & Pendingin', 'desc' => 'Es balok kristal pendingin sayur daun, cabai & lauk segar'],
                    ['cat' => 'Transportasi Pasar',  'desc' => 'BBM pick-up angkutan subuh Pasar Induk & parkir bongkar muat'],
                    ['cat' => 'Listrik & Air',       'desc' => 'Token listrik chiller warung, air bersih & iuran kebersihan harian'],
                ];
                $opsPick = $opsCategories[$dayIdx % count($opsCategories)];
                $opsAmount = mt_rand(13, 19) * 5000; // Rp 65.000 - Rp 95.000

                $expBatch[] = [
                    'user_id'      => $owner->id,
                    'category'     => $opsPick['cat'],
                    'description'  => $opsPick['desc'],
                    'amount'       => $opsAmount,
                    'expense_date' => $dateStr,
                    'notes'        => 'Biaya operasional rutin harian warung',
                    'created_at'   => $dateStr . ' 13:30:00',
                    'updated_at'   => $dateStr . ' 13:30:00',
                ];

                $spoilageAmount = 0;
                if ($dayIdx % 4 === 3 || $dateStr === $endDateStr) {
                    $spoilageNames = ['Sawi Hijau & Daun Kemangi', 'Tomat Matang & Tauge', 'Cabai Rawit & Daun Bawang', 'Kol & Selada Segar'];
                    $spoilName = $spoilageNames[$dayIdx % count($spoilageNames)];
                    $spoilageAmount = mt_rand(4, 6) * 5000; // Rp 20.000 - Rp 30.000

                    $expBatch[] = [
                        'user_id'      => $owner->id,
                        'category'     => 'Barang Busuk/Susut',
                        'description'  => "Sortir susut sayur layu sore hari ({$spoilName})",
                        'amount'       => $spoilageAmount,
                        'expense_date' => $dateStr,
                        'notes'        => 'Pencatatan susut alami komoditas segar',
                        'created_at'   => $dateStr . ' 20:45:00',
                        'updated_at'   => $dateStr . ' 20:45:00',
                    ];
                }

                $totalDayExpenses = $opsAmount + $spoilageAmount;

                // 3. Susun 2 - 3 Nota Kulakan Pasar per Hari (Pasar Induk Subuh + Agen Grosir Pagi + Restock Siang Akhir Pekan)
                $isBusyDay = in_array($dow, [5, 6, 7], true);
                $purchaseInvoices = $isBusyDay
                    ? [
                        [
                            'supplier_id' => $supPasar?->id,
                            'share'       => 0.44,
                            'pool'        => $pasarPool,
                            'time'        => '05:15:00',
                            'payment'     => 'Tunai',
                            'notes'       => 'Kulakan Subuh Pasar Induk (Sayur Segar, Buah, Cabai & Rempah)',
                        ],
                        [
                            'supplier_id' => $supGrosir?->id,
                            'share'       => 0.40,
                            'pool'        => $grosirPool,
                            'time'        => '08:40:00',
                            'payment'     => 'Transfer',
                            'notes'       => 'Belanja Grosir Sembako (Beras, Telur, Minyak Goreng, Gula & Mie)',
                        ],
                        [
                            'supplier_id' => $supTambahan?->id,
                            'share'       => 0.16,
                            'pool'        => $grosirPool,
                            'time'        => '14:20:00',
                            'payment'     => 'Tunai',
                            'notes'       => 'Tambahan Stok Siang (Gas LPG, Air Galon/Dus, Es & Lauk Harian)',
                        ],
                    ]
                    : [
                        [
                            'supplier_id' => $supPasar?->id,
                            'share'       => 0.46,
                            'pool'        => $pasarPool,
                            'time'        => '05:20:00',
                            'payment'     => 'Tunai',
                            'notes'       => 'Kulakan Subuh Pasar Induk (Sayur Segar, Cabai & Bumbu Dapur)',
                        ],
                        [
                            'supplier_id' => $supGrosir?->id,
                            'share'       => 0.54,
                            'pool'        => $grosirPool,
                            'time'        => '08:50:00',
                            'payment'     => ($dayIdx % 2 === 0 ? 'Transfer' : 'Tunai'),
                            'notes'       => 'Belanja Agen Grosir Sembako, Minyak, Telur & Kebutuhan Harian',
                        ],
                    ];

                $actualDayPurchases = 0.0;
                foreach ($purchaseInvoices as $invIdx => $inv) {
                    $isLastInv = ($invIdx === count($purchaseInvoices) - 1);
                    $invTarget = $isLastInv
                        ? max(500000.0, $targetPurchase - $actualDayPurchases)
                        : round($targetPurchase * $inv['share'], -3);

                    $lines = $this->buildPurchaseLines($inv['pool'], $invTarget, $dayIdx + ($invIdx * 7));
                    $invTotal = (float) array_sum(array_column($lines, 'subtotal'));
                    $actualDayPurchases += $invTotal;

                    $ts = $dateStr . ' ' . $inv['time'];
                    $purchaseId = DB::table('purchases')->insertGetId([
                        'user_id'        => $owner->id,
                        'supplier_id'    => $inv['supplier_id'],
                        'purchase_date'  => $dateStr,
                        'total_amount'   => $invTotal,
                        'payment_method' => $inv['payment'],
                        'notes'          => $inv['notes'],
                        'receipt_path'   => null,
                        'created_at'     => $ts,
                        'updated_at'     => $ts,
                    ]);

                    $pItemsInsert = [];
                    foreach ($lines as $line) {
                        $pItemsInsert[] = [
                            'purchase_id'    => $purchaseId,
                            'ingredient_id'  => $line['ingredient_id'],
                            'quantity'       => $line['quantity'],
                            'price_per_unit' => $line['price_per_unit'],
                            'subtotal'       => $line['subtotal'],
                            'created_at'     => $ts,
                            'updated_at'     => $ts,
                        ];

                        $priceBatch[] = [
                            'ingredient_id'  => $line['ingredient_id'],
                            'supplier_id'    => $inv['supplier_id'],
                            'price_per_unit' => $line['price_per_unit'],
                            'quantity'       => $line['quantity'],
                            'purchased_at'   => $dateStr,
                            'notes'          => $inv['notes'],
                            'created_at'     => $ts,
                            'updated_at'     => $ts,
                        ];
                    }
                    DB::table('purchase_items')->insert($pItemsInsert);
                }

                // 4. Hitung Target Omzet Penjualan Harian
                // Menjaga Margin Bersih Dashboard ((Omzet - (Kulakan + Beban)) / Omzet) di 15.8% - 17.6%
                // sekaligus Markup atas Kulakan di ~19.6% - 22.0% (100% di dalam rentang 15% - 22%)
                $baseNetMarginPct = $isBusyDay
                    ? (16.8 + (mt_rand(0, 8) / 10.0))   // 16.8% - 17.6% saat Jumat-Minggu
                    : (15.8 + (mt_rand(0, 11) / 10.0)); // 15.8% - 16.9% saat Senin-Kamis

                $totalDayOutflow = $actualDayPurchases + $totalDayExpenses;
                $targetRevenue   = round($totalDayOutflow / (1.0 - ($baseNetMarginPct / 100.0)), -3);

                // 5. Susun 4 Sesi Penjualan Harian (DailySale + DailySaleItem)
                $saleSessions = [
                    [
                        'time'    => '07:40:00',
                        'share'   => 0.34,
                        'buyer'   => 'Eceran',
                        'payment' => 'Tunai',
                        'user_id' => $staff->id,
                        'notes'   => 'Rekap Barang Keluar Pagi (Belanja Sayur & Bumbu Ibu Rumah Tangga)',
                    ],
                    [
                        'time'    => '10:50:00',
                        'share'   => 0.24,
                        'buyer'   => 'Reseller',
                        'payment' => ($dayIdx % 2 === 0 ? 'Transfer' : 'Tunai'),
                        'user_id' => $owner->id,
                        'notes'   => 'Rekap Pesanan Langganan Warung Makan & Katering',
                    ],
                    [
                        'time'    => '15:30:00',
                        'share'   => 0.22,
                        'buyer'   => 'Eceran',
                        'payment' => 'QRIS',
                        'user_id' => $staff->id,
                        'notes'   => 'Rekap Penjualan Siang - Sore (Sembako & Kebutuhan Dapur)',
                    ],
                    [
                        'time'    => '20:20:00',
                        'share'   => 0.20,
                        'buyer'   => 'Eceran',
                        'payment' => 'Tunai',
                        'user_id' => $staff->id,
                        'notes'   => 'Rekap Penjualan Malam & Penutupan Etalase Warung',
                    ],
                ];

                $runningDayRev = 0.0;
                $soldPerMenuToday = [];

                foreach ($saleSessions as $sIdx => $sess) {
                    $isLastSess = ($sIdx === count($saleSessions) - 1);
                    $sessTarget = $isLastSess
                        ? max(500000.0, $targetRevenue - $runningDayRev)
                        : round($targetRevenue * $sess['share'], -3);

                    $saleLines = $this->buildSaleSessionLines($catalogMeta, $sessTarget, $sess['buyer'], $dayIdx, $sIdx);

                    $sessRev = 0.0;
                    $sessHpp = 0.0;
                    foreach ($saleLines as $sl) {
                        $sessRev += $sl['subtotal_revenue'];
                        $sessHpp += $sl['subtotal_hpp'];
                        $soldPerMenuToday[$sl['menu_item_id']] = ($soldPerMenuToday[$sl['menu_item_id']] ?? 0) + $sl['qty_sold'];
                    }
                    $runningDayRev += $sessRev;

                    $saleTs = $dateStr . ' ' . $sess['time'];
                    $saleId = DB::table('daily_sales')->insertGetId([
                        'user_id'        => $sess['user_id'],
                        'sale_date'      => $dateStr,
                        'total_revenue'  => $sessRev,
                        'total_hpp'      => $sessHpp,
                        'gross_profit'   => $sessRev - $sessHpp,
                        'payment_method' => $sess['payment'],
                        'notes'          => $sess['notes'],
                        'created_at'     => $saleTs,
                        'updated_at'     => $saleTs,
                    ]);

                    $sItemsInsert = [];
                    foreach ($saleLines as $sl) {
                        $sItemsInsert[] = [
                            'daily_sale_id'       => $saleId,
                            'menu_item_id'        => $sl['menu_item_id'],
                            'buyer_type'          => $sess['buyer'],
                            'qty_sold'            => $sl['qty_sold'],
                            'selling_price'       => $sl['selling_price'],
                            'hpp_per_item'        => $sl['hpp_per_item'],
                            'subtotal_revenue'    => $sl['subtotal_revenue'],
                            'subtotal_hpp'        => $sl['subtotal_hpp'],
                            'contribution_margin' => $sl['contribution_margin'],
                            'created_at'          => $saleTs,
                            'updated_at'          => $saleTs,
                        ];
                    }
                    DB::table('daily_sale_items')->insert($sItemsInsert);
                }

                // 6. Catat ProductionLog harian untuk komoditas segar/kemas ulang (mendukung BI Waste Analysis)
                foreach ($soldPerMenuToday as $menuId => $qtySold) {
                    $meta = $catalogMeta[$menuId] ?? null;
                    if (! $meta) {
                        continue;
                    }
                    if ($meta['perish'] >= 3 || $meta['ratio'] < 1.0) {
                        $wasteUnit = $meta['perish'] >= 3 ? max(0, (int) floor($qtySold * (mt_rand(1, 4) / 100.0))) : 0;
                        $prodBatch[] = [
                            'menu_item_id'    => $menuId,
                            'quantity'        => $qtySold + $wasteUnit,
                            'production_date' => $dateStr,
                            'created_at'      => $dateStr . ' 06:15:00',
                            'updated_at'      => $dateStr . ' 06:15:00',
                        ];
                    }
                }

                $dayIdx++;
            }

            foreach (array_chunk($expBatch, 200) as $chunk) {
                DB::table('expenses')->insert($chunk);
            }
            foreach (array_chunk($priceBatch, 300) as $chunk) {
                DB::table('ingredient_prices')->insert($chunk);
            }
            foreach (array_chunk($prodBatch, 300) as $chunk) {
                DB::table('production_logs')->insert($chunk);
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        $this->command?->info(
            "DemoTransaksiSeeder berhasil dijalankan: {$dayIdx} hari transaksi ("
            . $startDate->translatedFormat('j M Y') . ' - ' . $endDate->translatedFormat('j M Y')
            . ') telah dibuat tanpa mengubah stok komoditas.'
        );
    }

    /**
     * Bersihkan tabel transaksi sebelum mengisi data demo baru agar seeder idempoten.
     */
    private function clearExistingDemoTransactions(): void
    {
        $tables = [
            'daily_sale_items',
            'daily_sales',
            'purchase_items',
            'purchases',
            'ingredient_prices',
            'expenses',
            'production_logs',
        ];

        Schema::disableForeignKeyConstraints();
        try {
            foreach ($tables as $table) {
                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    /**
     * Susun item belanja kulakan pasar yang akurat (subtotal == quantity * price_per_unit)
     * dan totalnya tepat mendekati $targetAmount menggunakan komoditas yang sudah ada.
     *
     * @param  Collection<int, Ingredient>  $pool
     * @return array<int, array{ingredient_id: int, quantity: float, price_per_unit: float, subtotal: float}>
     */
    private function buildPurchaseLines(Collection $pool, float $targetAmount, int $seedOffset): array
    {
        $selected = [];
        foreach ($pool->values() as $idx => $ing) {
            $pop = max(1, min(5, (int) ($ing->popularity_score ?? 3)));
            if ($pop >= 5 || (($idx + $seedOffset) % 3 === 0) || (($idx + $seedOffset) % 5 === 0 && $pop >= 4)) {
                $selected[] = $ing;
            }
        }

        if (count($selected) < 8) {
            $selected = $pool->take(12)->all();
        } elseif (count($selected) > 20) {
            // Rotasi agar semua komoditas kebagian histori pembelian sepanjang bulan
            $offset = ($seedOffset * 3) % count($selected);
            $rotated = array_merge(array_slice($selected, $offset), array_slice($selected, 0, $offset));
            $selected = array_slice($rotated, 0, 18);
        }

        $draft = [];
        $rawSum = 0.0;
        foreach ($selected as $ing) {
            $cost = (float) $ing->cost_per_unit;
            if ($cost <= 0) {
                continue;
            }
            $pop = max(1, min(5, (int) ($ing->popularity_score ?? 3)));
            // Bobot alokasi rupiah per item proporsional dengan tingkat kelarisan
            $weightValue = match ($pop) {
                5 => mt_rand(14, 22),
                4 => mt_rand(8, 13),
                3 => mt_rand(4, 7),
                default => mt_rand(2, 4),
            } * 25000.0;

            $qty = max(1.0, round($weightValue / $cost));
            $sub = $qty * $cost;
            $rawSum += $sub;

            $draft[] = [
                'ingredient_id'  => (int) $ing->id,
                'quantity'       => $qty,
                'price_per_unit' => $cost,
                'subtotal'       => $sub,
            ];
        }

        if (empty($draft) || $rawSum <= 0) {
            return [];
        }

        // Skala proporsional ke target nominal faktur
        $scale = $targetAmount / $rawSum;
        $currentSum = 0.0;
        foreach ($draft as &$row) {
            $row['quantity'] = max(1.0, (float) round($row['quantity'] * $scale));
            $row['subtotal'] = round($row['quantity'] * $row['price_per_unit'], 2);
            $currentSum += $row['subtotal'];
        }
        unset($row);

        // Urutkan dari harga satuan terkecil ke terbesar untuk penyesuaian presisi kuantitas bulat
        usort($draft, fn ($a, $b) => $a['price_per_unit'] <=> $b['price_per_unit']);

        $guard = 0;
        while (abs($targetAmount - $currentSum) >= 4000 && $guard < 400) {
            $diff = $targetAmount - $currentSum;
            $changed = false;

            if ($diff > 0) {
                // Cari item dengan harga satuan <= $diff (atau harga terkecil jika diff masih cukup dekat)
                $bestIdx = null;
                foreach ($draft as $i => $r) {
                    if ($r['price_per_unit'] <= $diff + 2500) {
                        $bestIdx = $i;
                    }
                }
                if ($bestIdx === null) {
                    $bestIdx = 0;
                    if (abs(($currentSum + $draft[0]['price_per_unit']) - $targetAmount) >= abs($diff)) {
                        break;
                    }
                }
                $draft[$bestIdx]['quantity'] += 1.0;
                $draft[$bestIdx]['subtotal'] = round($draft[$bestIdx]['quantity'] * $draft[$bestIdx]['price_per_unit'], 2);
                $currentSum += $draft[$bestIdx]['price_per_unit'];
                $changed = true;
            } else {
                $absDiff = abs($diff);
                $bestIdx = null;
                foreach ($draft as $i => $r) {
                    if ($r['quantity'] > 1.0 && $r['price_per_unit'] <= $absDiff + 2500) {
                        $bestIdx = $i;
                    }
                }
                if ($bestIdx === null) {
                    foreach ($draft as $i => $r) {
                        if ($r['quantity'] > 1.0 && abs(($currentSum - $r['price_per_unit']) - $targetAmount) < $absDiff) {
                            $bestIdx = $i;
                            break;
                        }
                    }
                }
                if ($bestIdx !== null) {
                    $draft[$bestIdx]['quantity'] -= 1.0;
                    $draft[$bestIdx]['subtotal'] = round($draft[$bestIdx]['quantity'] * $draft[$bestIdx]['price_per_unit'], 2);
                    $currentSum -= $draft[$bestIdx]['price_per_unit'];
                    $changed = true;
                }
            }

            if (! $changed) {
                break;
            }
            $guard++;
        }

        return $draft;
    }

    /**
     * Susun item penjualan per sesi (DailySaleItem) menggunakan harga & HPP asli MenuItem,
     * memastikan semua 96 komoditas terdistribusi natural dan total omzet sesi akurat.
     *
     * @param  array<int, array<string, mixed>>  $catalogMeta
     * @return array<int, array<string, float|int>>
     */
    private function buildSaleSessionLines(array $catalogMeta, float $targetRev, string $buyerType, int $dayIdx, int $sessIdx): array
    {
        $candidates = [];
        $allKeys = array_keys($catalogMeta);

        foreach ($allKeys as $pos => $menuId) {
            $meta = $catalogMeta[$menuId];
            $pop  = $meta['pop'];

            // Distribusi frekuensi tampil agar kuadran BCG (Star, Plowhorse, Puzzle, Dog) & Regresi terbentuk natural
            $include = match ($pop) {
                5 => (($pos + $dayIdx + $sessIdx) % 2 === 0),
                4 => (($pos + $dayIdx + ($sessIdx * 2)) % 3 === 0),
                default => (($pos + $dayIdx) % 4 === ($sessIdx % 4)),
            };

            if ($include) {
                $candidates[] = $meta;
            }
        }

        $maxSessionItems = mt_rand(16, 24);
        if (count($candidates) < 12) {
            $candidates = array_slice(array_values($catalogMeta), 0, 16);
        } elseif (count($candidates) > $maxSessionItems) {
            $offset = (($dayIdx * 5) + ($sessIdx * 7)) % count($candidates);
            $rotated = array_merge(array_slice($candidates, $offset), array_slice($candidates, 0, $offset));
            $candidates = array_slice($rotated, 0, $maxSessionItems);
        }

        $draft = [];
        $rawRev = 0.0;

        foreach ($candidates as $meta) {
            /** @var MenuItem $menu */
            $menu = $meta['menu'];
            $sellPrice = (float) $menu->price_eceran;
            if ($buyerType === 'Reseller' && (float) $menu->price_reseller > 0) {
                $sellPrice = (float) $menu->price_reseller;
            } elseif ($buyerType === 'Agen' && (float) $menu->price_agen > 0) {
                $sellPrice = (float) $menu->price_agen;
            }

            if ($sellPrice <= 0) {
                continue;
            }

            $hpp = (float) $menu->hpp;
            $pop = (int) $meta['pop'];

            $targetSpend = match ($pop) {
                5 => mt_rand(16, 28),
                4 => mt_rand(8, 15),
                3 => mt_rand(3, 7),
                default => mt_rand(1, 3),
            } * 12000.0;

            $qty = max(1, (int) round($targetSpend / $sellPrice));
            $subRev = $qty * $sellPrice;
            $subHpp = $qty * $hpp;
            $rawRev += $subRev;

            $draft[] = [
                'menu_item_id'        => (int) $menu->id,
                'qty_sold'            => $qty,
                'selling_price'       => $sellPrice,
                'hpp_per_item'        => $hpp,
                'subtotal_revenue'    => $subRev,
                'subtotal_hpp'        => $subHpp,
                'contribution_margin' => $subRev - $subHpp,
            ];
        }

        if (empty($draft) || $rawRev <= 0) {
            return [];
        }

        $scale = $targetRev / $rawRev;
        $currentRev = 0.0;
        foreach ($draft as &$row) {
            $row['qty_sold']            = max(1, (int) round($row['qty_sold'] * $scale));
            $row['subtotal_revenue']    = round($row['qty_sold'] * $row['selling_price'], 2);
            $row['subtotal_hpp']        = round($row['qty_sold'] * $row['hpp_per_item'], 2);
            $row['contribution_margin'] = round($row['subtotal_revenue'] - $row['subtotal_hpp'], 2);
            $currentRev += $row['subtotal_revenue'];
        }
        unset($row);

        // Penyesuaian kuantitas integer presisi agar total omzet sesi akurat terhadap target
        usort($draft, fn ($a, $b) => $a['selling_price'] <=> $b['selling_price']);

        $guard = 0;
        while (abs($targetRev - $currentRev) >= 2000 && $guard < 500) {
            $diff = $targetRev - $currentRev;
            $changed = false;

            if ($diff > 0) {
                $bestIdx = null;
                foreach ($draft as $i => $r) {
                    if ($r['selling_price'] <= $diff + 1500) {
                        $bestIdx = $i;
                    }
                }
                if ($bestIdx === null) {
                    if (abs(($currentRev + $draft[0]['selling_price']) - $targetRev) >= abs($diff)) {
                        break;
                    }
                    $bestIdx = 0;
                }
                $draft[$bestIdx]['qty_sold'] += 1;
                $draft[$bestIdx]['subtotal_revenue']    = round($draft[$bestIdx]['qty_sold'] * $draft[$bestIdx]['selling_price'], 2);
                $draft[$bestIdx]['subtotal_hpp']        = round($draft[$bestIdx]['qty_sold'] * $draft[$bestIdx]['hpp_per_item'], 2);
                $draft[$bestIdx]['contribution_margin'] = round($draft[$bestIdx]['subtotal_revenue'] - $draft[$bestIdx]['subtotal_hpp'], 2);
                $currentRev += $draft[$bestIdx]['selling_price'];
                $changed = true;
            } else {
                $absDiff = abs($diff);
                $bestIdx = null;
                foreach ($draft as $i => $r) {
                    if ($r['qty_sold'] > 1 && $r['selling_price'] <= $absDiff + 1500) {
                        $bestIdx = $i;
                    }
                }
                if ($bestIdx === null) {
                    foreach ($draft as $i => $r) {
                        if ($r['qty_sold'] > 1 && abs(($currentRev - $r['selling_price']) - $targetRev) < $absDiff) {
                            $bestIdx = $i;
                            break;
                        }
                    }
                }
                if ($bestIdx !== null) {
                    $draft[$bestIdx]['qty_sold'] -= 1;
                    $draft[$bestIdx]['subtotal_revenue']    = round($draft[$bestIdx]['qty_sold'] * $draft[$bestIdx]['selling_price'], 2);
                    $draft[$bestIdx]['subtotal_hpp']        = round($draft[$bestIdx]['qty_sold'] * $draft[$bestIdx]['hpp_per_item'], 2);
                    $draft[$bestIdx]['contribution_margin'] = round($draft[$bestIdx]['subtotal_revenue'] - $draft[$bestIdx]['subtotal_hpp'], 2);
                    $currentRev -= $draft[$bestIdx]['selling_price'];
                    $changed = true;
                }
            }

            if (! $changed) {
                break;
            }
            $guard++;
        }

        return $draft;
    }
}
