<?php

namespace App\Services;

use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Service tunggal perhitungan SPK Metode Simple Additive Weighting (SAW),
 * Guardrail FIFO, dan kuantitas Order-Up-To pada STOKKU ERP.
 *
 * Spesifikasi Kriteria (Seluruhnya Benefit):
 *  - C1 (0.35): Kekritisan Status Stok — Skala 1–3 (3=Habis, 2=Menipis, 1=Aman)
 *  - C2 (0.30): Perishability / Cepat Busuk — Skala 1–3 (3=Sayur/Daun <=2 hari, 2=Umbi 3–7 hari, 1=Kering >7 hari)
 *  - C3 (0.20): Indeks Kelarisan Harian — Skala 1–5 (5=>=85%, 4=70–84%, 3=50–69%, 2=30–49%, 1=<30%)
 *  - C4 (0.15): Indeks Margin HPP Moving Average — Skala 1–5 (5=>=Rp10.000, 4=Rp5.000–9.999, 3=Rp3.500–4.999, 2=Rp2.500–3.499, 1=<Rp2.500)
 *
 * Seluruh normalisasi r_ij = x_ij / max(x_ij) dan preferensi V_i = Σ(w_j * r_ij)
 * diproses dalam floating-point penuh (IEEE 754 double precision) tanpa pembulatan di tengah proses.
 */
class SawService
{
    public const WEIGHT_C1 = 0.35;
    public const WEIGHT_C2 = 0.30;
    public const WEIGHT_C3 = 0.20;
    public const WEIGHT_C4 = 0.15;

    private const FLOAT_EPSILON = 1e-9;

    /**
     * Resolusi bobot kriteria SAW (Default: C1=0.35, C2=0.30, C3=0.20, C4=0.15)
     * menggunakan floating-point penuh tanpa pembulatan nilai bobot.
     */
    public function resolveWeights(?Request $request = null): array
    {
        if ($request === null) {
            return $this->defaultWeights();
        }

        $w1 = (float) $request->input('w1', 35);
        $w2 = (float) $request->input('w2', 30);
        $w3 = (float) $request->input('w3', 20);
        $w4 = (float) $request->input('w4', 15);

        if ($w1 <= 1.0 && $w2 <= 1.0 && $w3 <= 1.0 && $w4 <= 1.0 && ($w1 + $w2 + $w3 + $w4) > 0.0) {
            $w1 *= 100.0;
            $w2 *= 100.0;
            $w3 *= 100.0;
            $w4 *= 100.0;
        }

        $sum = $w1 + $w2 + $w3 + $w4;
        if ($sum <= 0.0) {
            return $this->defaultWeights();
        }

        return [
            'c1'     => $w1 / $sum,
            'c2'     => $w2 / $sum,
            'c3'     => $w3 / $sum,
            'c4'     => $w4 / $sum,
            'c1_pct' => round(($w1 / $sum) * 100.0, 0),
            'c2_pct' => round(($w2 / $sum) * 100.0, 0),
            'c3_pct' => round(($w3 / $sum) * 100.0, 0),
            'c4_pct' => round(($w4 / $sum) * 100.0, 0),
        ];
    }

    public function defaultWeights(): array
    {
        return [
            'c1'     => self::WEIGHT_C1,
            'c2'     => self::WEIGHT_C2,
            'c3'     => self::WEIGHT_C3,
            'c4'     => self::WEIGHT_C4,
            'c1_pct' => 35,
            'c2_pct' => 30,
            'c3_pct' => 20,
            'c4_pct' => 15,
        ];
    }

    /**
     * C1: Kekritisan Status Stok — Skala 1–3 (3=Habis, 2=Menipis, 1=Aman).
     */
    public function mapC1StockStatus(?string $status, ?float $currentStock = null, ?float $minStock = null): int
    {
        $normalized = strtolower(trim((string) $status));

        if ($normalized === Ingredient::STATUS_HABIS || ($currentStock !== null && $currentStock <= 0.0 && $normalized !== Ingredient::STATUS_AMAN && $normalized !== Ingredient::STATUS_MENIPIS)) {
            return 3;
        }

        if ($currentStock !== null && $currentStock <= 0.0 && $normalized === '') {
            return 3;
        }

        if ($normalized === Ingredient::STATUS_HABIS) {
            return 3;
        }

        if ($normalized === Ingredient::STATUS_MENIPIS) {
            return 2;
        }

        if ($normalized === Ingredient::STATUS_AMAN) {
            return 1;
        }

        if ($currentStock !== null && $currentStock <= 0.0) {
            return 3;
        }

        if ($currentStock !== null && $minStock !== null && $minStock > 0.0 && $currentStock <= $minStock) {
            return 2;
        }

        return 1;
    }

    /**
     * C2: Perishability / Cepat Busuk — Skala 1–3
     * (3=Sayur/Daun <=2 hari, 2=Umbi 3–7 hari, 1=Kering >7 hari).
     */
    public function mapC2Perishability(int $perishabilityScore = 2, ?float $shelfLifeDays = null): int
    {
        if ($shelfLifeDays !== null) {
            if ($shelfLifeDays <= 2.0) {
                return 3;
            }
            if ($shelfLifeDays <= 7.0) {
                return 2;
            }

            return 1;
        }

        return max(1, min(3, $perishabilityScore));
    }

    /**
     * C3: Indeks Kelarisan Harian — Konversi Skala 1–5 dari persentase kelarisan harian (%):
     * 5 = >=85%, 4 = 70–84%, 3 = 50–69%, 2 = 30–49%, 1 = <30%.
     */
    public function mapC3PopularityIndex(float $dailySellThroughPercent): int
    {
        if ($dailySellThroughPercent + self::FLOAT_EPSILON >= 85.0) {
            return 5;
        }
        if ($dailySellThroughPercent + self::FLOAT_EPSILON >= 70.0) {
            return 4;
        }
        if ($dailySellThroughPercent + self::FLOAT_EPSILON >= 50.0) {
            return 3;
        }
        if ($dailySellThroughPercent + self::FLOAT_EPSILON >= 30.0) {
            return 2;
        }

        return 1;
    }

    /**
     * C4: Indeks Margin HPP Moving Average — Konversi Skala 1–5 dari nominal margin (Rp):
     * 5 = >=Rp10.000, 4 = Rp5.000–Rp9.999, 3 = Rp3.500–Rp4.999, 2 = Rp2.500–Rp3.499, 1 = <Rp2.500.
     */
    public function mapC4MarginIndex(float $marginRp): int
    {
        if ($marginRp + self::FLOAT_EPSILON >= 10000.0) {
            return 5;
        }
        if ($marginRp + self::FLOAT_EPSILON >= 5000.0) {
            return 4;
        }
        if ($marginRp + self::FLOAT_EPSILON >= 3500.0) {
            return 3;
        }
        if ($marginRp + self::FLOAT_EPSILON >= 2500.0) {
            return 2;
        }

        return 1;
    }

    /**
     * Rumus Kuantitas Belanja Order-Up-To:
     * Q_beli = max(0, S_target - S_sisa)
     */
    public function calculateOrderUpToQty(float $sTarget, float $sSisa): float
    {
        return max(0.0, $sTarget - $sSisa);
    }

    /**
     * Aturan Threshold Keputusan & Guardrail FIFO berdasarkan V_i (floating-point penuh):
     *  - V_i >= 0.800 -> Wajib Beli Segera
     *  - 0.650 <= V_i < 0.800 -> Prioritas Tinggi / Siaga Restock
     *  - 0.450 <= V_i < 0.650 (C1 = 1 & Flag FIFO Aktif) -> Tahan Belanja — Habiskan Stok FIFO
     *  - 0.450 <= V_i < 0.650 (C1 = 1 & Flag FIFO Nonaktif) -> Stok Aman (Pantau / Tunda Beli)
     *  - V_i < 0.450 -> Prioritas Rendah (Belum Perlu Beli)
     */
    public function resolveDecision(float $vi, int $c1, bool $isFifo): array
    {
        if ($vi + self::FLOAT_EPSILON >= 0.800) {
            return [
                'code'              => 'WAJIB_BELI_SEGERA',
                'label'             => 'Wajib Beli Segera',
                'priority_level'    => 'utama',
                'card_border'       => 'border-red-500',
                'badge_class'       => 'bg-red-50 text-red-700 border-red-200',
                'score_badge_class' => 'bg-red-600 text-white',
            ];
        }

        if ($vi + self::FLOAT_EPSILON >= 0.650) {
            return [
                'code'              => 'PRIORITAS_TINGGI',
                'label'             => 'Prioritas Tinggi / Siaga Restock',
                'priority_level'    => 'tinggi',
                'card_border'       => 'border-amber-500',
                'badge_class'       => 'bg-amber-50 text-amber-800 border-amber-200',
                'score_badge_class' => 'bg-amber-500 text-slate-950',
            ];
        }

        if ($vi + self::FLOAT_EPSILON >= 0.450) {
            if ($c1 === 1 && $isFifo) {
                return [
                    'code'              => 'TAHAN_BELANJA_FIFO',
                    'label'             => 'Tahan Belanja — Habiskan Stok FIFO',
                    'priority_level'    => 'fifo_hold',
                    'card_border'       => 'border-orange-500',
                    'badge_class'       => 'bg-orange-50 text-orange-800 border-orange-200',
                    'score_badge_class' => 'bg-orange-500 text-white',
                ];
            }

            if ($c1 === 1 && ! $isFifo) {
                return [
                    'code'              => 'STOK_AMAN_PANTAU',
                    'label'             => 'Stok Aman (Pantau / Tunda Beli)',
                    'priority_level'    => 'aman',
                    'card_border'       => 'border-emerald-500',
                    'badge_class'       => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'score_badge_class' => 'bg-emerald-600 text-white',
                ];
            }

            // Fallback untuk komoditas non-perishable yang stoknya menipis/habis (C1 >= 2) namun V_i berada di 0.450 - 0.649
            return [
                'code'              => 'PRIORITAS_TINGGI',
                'label'             => 'Prioritas Tinggi / Siaga Restock',
                'priority_level'    => 'tinggi',
                'card_border'       => 'border-amber-500',
                'badge_class'       => 'bg-amber-50 text-amber-800 border-amber-200',
                'score_badge_class' => 'bg-amber-500 text-slate-950',
            ];
        }

        return [
            'code'              => 'PRIORITAS_RENDAH',
            'label'             => 'Prioritas Rendah (Belum Perlu Beli)',
            'priority_level'    => 'rendah',
            'card_border'       => 'border-slate-300',
            'badge_class'       => 'bg-slate-100 text-slate-700 border-slate-200',
            'score_badge_class' => 'bg-slate-600 text-white',
        ];
    }

    /**
     * Evaluasi langsung matriks alternatif SAW (untuk validasi sampel uji maupun objek data terstruktur)
     * menggunakan floating-point penuh tanpa pembulatan di tengah proses.
     *
     * Setiap elemen input mendukung key/property:
     *  - code, name, c1 (atau stock_status), c2, c3 (atau daily_sell_pct), c4 (atau margin_rp),
     *    is_fifo, s_target, s_sisa, unit
     */
    public function evaluateMatrix(iterable $alternatives, ?array $weights = null): Collection
    {
        $w = $weights ?? $this->defaultWeights();
        $rows = collect($alternatives)->map(function ($alt) {
            $data = is_array($alt) ? $alt : (array) $alt;

            $c1 = isset($data['c1'])
                ? (int) $data['c1']
                : $this->mapC1StockStatus(
                    $data['stock_status'] ?? null,
                    isset($data['s_sisa']) ? (float) $data['s_sisa'] : (isset($data['current_stock']) ? (float) $data['current_stock'] : null),
                    isset($data['min_stock']) ? (float) $data['min_stock'] : null
                );

            $c2 = isset($data['c2'])
                ? (int) $data['c2']
                : $this->mapC2Perishability(
                    (int) ($data['perishability_score'] ?? 2),
                    isset($data['shelf_life_days']) ? (float) $data['shelf_life_days'] : null
                );

            $c3 = isset($data['c3'])
                ? (int) $data['c3']
                : $this->mapC3PopularityIndex((float) ($data['daily_sell_pct'] ?? 50.0));

            $c4 = isset($data['c4'])
                ? (int) $data['c4']
                : $this->mapC4MarginIndex((float) ($data['margin_rp'] ?? 3000.0));

            $isFifo  = (bool) ($data['is_fifo'] ?? false);
            $sTarget = (float) ($data['s_target'] ?? $data['target_stock'] ?? 0.0);
            $sSisa   = (float) ($data['s_sisa'] ?? $data['current_stock'] ?? 0.0);
            $qBeli   = $this->calculateOrderUpToQty($sTarget, $sSisa);

            return (object) [
                'code'       => $data['code'] ?? null,
                'name'       => $data['name'] ?? '-',
                'unit'       => $data['unit'] ?? 'unit',
                'c1_raw'     => (float) $c1,
                'c2_raw'     => (float) $c2,
                'c3_raw'     => (float) $c3,
                'c4_raw'     => (float) $c4,
                'is_fifo'    => $isFifo,
                's_target'   => $sTarget,
                's_sisa'     => $sSisa,
                'q_beli'     => $qBeli,
            ];
        });

        if ($rows->isEmpty()) {
            return collect();
        }

        // Nilai maksimum tiap kriteria benefit tanpa pembulatan (proteksi Division by Zero)
        $maxC1 = max(1.0, (float) $rows->max('c1_raw'));
        $maxC2 = max(1.0, (float) $rows->max('c2_raw'));
        $maxC3 = max(1.0, (float) $rows->max('c3_raw'));
        $maxC4 = max(1.0, (float) $rows->max('c4_raw'));

        $w1 = (float) $w['c1'];
        $w2 = (float) $w['c2'];
        $w3 = (float) $w['c3'];
        $w4 = (float) $w['c4'];

        return $rows->map(function ($item) use ($maxC1, $maxC2, $maxC3, $maxC4, $w1, $w2, $w3, $w4) {
            // Normalisasi Benefit r_ij = x_ij / max(x_ij) — floating-point penuh
            $r1 = $item->c1_raw / $maxC1;
            $r2 = $item->c2_raw / $maxC2;
            $r3 = $item->c3_raw / $maxC3;
            $r4 = $item->c4_raw / $maxC4;

            // Nilai terbobot & Preferensi V_i = Σ(w_j * r_ij) — floating-point penuh
            $v1 = $r1 * $w1;
            $v2 = $r2 * $w2;
            $v3 = $r3 * $w3;
            $v4 = $r4 * $w4;
            $vi = $v1 + $v2 + $v3 + $v4;

            $decision = $this->resolveDecision($vi, (int) $item->c1_raw, $item->is_fifo);

            $item->r1                  = $r1;
            $item->r2                  = $r2;
            $item->r3                  = $r3;
            $item->r4                  = $r4;
            $item->v1                  = $v1;
            $item->v2                  = $v2;
            $item->v3                  = $v3;
            $item->v4                  = $v4;
            $item->saw_score_raw       = $vi;
            $item->saw_score_exact     = $vi;
            $item->saw_score           = round($vi, 3);
            $item->saw_score_formatted = number_format($vi, 3, ',', '.');
            $item->decision_code       = $decision['code'];
            $item->decision_label      = $decision['label'];
            $item->priority_level      = $decision['priority_level'];

            return $item;
        })
        ->sort(fn ($a, $b) => $b->saw_score_raw <=> $a->saw_score_raw)
        ->values()
        ->map(function ($item, int $idx) {
            $item->rank      = $idx + 1;
            $item->saw_rank  = $idx + 1;
            $item->peringkat = $idx + 1;

            return $item;
        });
    }

    /**
     * Evaluasi koleksi model Eloquent Ingredient warung menjadi peringkat SPK SAW lengkap
     * beserta Guardrail FIFO dan kuantitas Order-Up-To: Q_beli = max(0, S_target - S_sisa).
     *
     * @param  Collection<int, Ingredient>  $ingredients
     * @param  array<int, array<string, mixed>>  $bcgByIngredientId
     * @return array{items: Collection, max_values: array<string, float>}
     */
    public function evaluateIngredients(Collection $ingredients, array $bcgByIngredientId = [], ?array $weights = null, int $days = 30): array
    {
        $w = $weights ?? $this->defaultWeights();

        if ($ingredients->isEmpty()) {
            return [
                'items'      => collect(),
                'max_values' => ['c1' => 1.0, 'c2' => 1.0, 'c3' => 1.0, 'c4' => 1.0],
            ];
        }

        // Tahap A: Bangun Matriks Keputusan (X) berdasarkan skala kriteria final SINTA
        $sawRaw = $ingredients->map(function (Ingredient $ing) use ($bcgByIngredientId, $days) {
            $linked = $bcgByIngredientId[$ing->id] ?? null;
            if ($linked === null && $ing->relationLoaded('recipeItems')) {
                $firstRecipeItem = $ing->recipeItems->first();
                $menu = $firstRecipeItem?->recipe?->menuItem;
                if ($menu) {
                    $linked = [
                        'category'         => 'Puzzle',
                        'category_label'   => 'Potensial (Puzzle)',
                        'menu_name'        => $menu->name,
                        'sale_unit'        => $menu->sale_unit ?: $ing->unit,
                        'ratio'            => max(0.001, (float) $firstRecipeItem->quantity),
                        'price_eceran'     => (float) $menu->price_eceran,
                        'hpp'              => (float) $menu->hpp,
                        'sold_qty'         => 0.0,
                        'cm_per_item'      => max(0.0, (float) $menu->price_eceran - (float) $menu->hpp),
                        'confidence_score' => 65,
                        'menu_model'       => $menu,
                    ];
                }
            }

            $currentStock = max(0.0, (float) $ing->current_stock);
            $minStock     = max(0.0, (float) $ing->min_stock);

            // Sinkronisasi status stok: habis (<=0), menipis (<=min_stock), aman (>min_stock)
            $rawStatus = strtolower(trim((string) $ing->stock_status));
            if ($currentStock <= 0.0) {
                $status = Ingredient::STATUS_HABIS;
            } elseif ($rawStatus !== '' && in_array($rawStatus, Ingredient::STATUSES, true)) {
                $status = $rawStatus;
            } else {
                $status = $ing->determineStockStatus();
            }

            // C1: Kekritisan Status Stok — Skala 1–3 (3=Habis, 2=Menipis, 1=Aman)
            $c1Scale = $this->mapC1StockStatus($status, $currentStock, $minStock);
            $c1Label = match ($c1Scale) {
                3       => '3/3 • Habis (0 ' . $ing->unit . ')',
                2       => '2/3 • Menipis (' . $this->formatQty($currentStock) . ' ' . $ing->unit . ')',
                default => '1/3 • Aman (' . $this->formatQty($currentStock) . ' ' . $ing->unit . ')',
            };

            // C2: Perishability / Cepat Busuk — Skala 1–3
            $c2Scale = $this->mapC2Perishability((int) ($ing->perishability_score ?? 2));
            $c2Label = match ($c2Scale) {
                3       => '3/3 • Sayur/Daun (<=2 hari)',
                2       => '2/3 • Umbi/Bumbu (3–7 hari)',
                default => '1/3 • Kering/Sembako (>7 hari)',
            };

            // Target stok penuh (S_target) & Kuantitas Belanja Order-Up-To: Q_beli = max(0, S_target - S_sisa)
            $sTarget = (float) ($ing->target_stock ?? ($ing->recommended_restock_qty > 0
                ? $ing->recommended_restock_qty
                : max(5.0, $minStock * 2.0)));
            $qBeli = $this->calculateOrderUpToQty($sTarget, $currentStock);

            // C3: Indeks Kelarisan Harian — Skala 1–5
            $soldQty = $linked ? (float) ($linked['sold_qty'] ?? 0.0) : 0.0;
            $ratio   = $linked ? max(0.001, (float) ($linked['ratio'] ?? 1.0)) : 1.0;

            if ($ing->getAttribute('daily_sell_rate_pct') !== null) {
                $dailySellPct = (float) $ing->getAttribute('daily_sell_rate_pct');
                $c3Scale      = $this->mapC3PopularityIndex($dailySellPct);
            } elseif ($ing->popularity_score !== null && (int) $ing->popularity_score >= 1 && (int) $ing->popularity_score <= 5) {
                $c3Scale      = (int) $ing->popularity_score;
                $dailySellPct = match ($c3Scale) {
                    5 => 90.0,
                    4 => 75.0,
                    3 => 60.0,
                    2 => 40.0,
                    default => 20.0,
                };
            } else {
                $avgDailyBase = ($soldQty * $ratio) / max(1, $days);
                $dailySellPct = ($avgDailyBase / max(1.0, $sTarget)) * 100.0;
                $c3Scale      = $this->mapC3PopularityIndex($dailySellPct);
            }
            $c3Label = 'Skala ' . $c3Scale . '/5 (' . number_format($soldQty, 0, ',', '.') . ' terjual)';

            // C4: Indeks Margin HPP Moving Average — Konversi Skala 1–5 dari nominal Margin Rp
            $costPerUnit = max(0.0, (float) $ing->cost_per_unit);
            $linkedPrice = $linked ? (float) ($linked['price_eceran'] ?? 0.0) : 0.0;
            $priceUnset  = $costPerUnit <= 0.0 || ($linked && $linkedPrice <= 0.0);

            if ($priceUnset) {
                $priceEceran   = $linkedPrice;
                $marginRp      = 0.0;
                $marginPct     = 0.0;
                $saleUnit      = $linked['sale_unit'] ?? $ing->unit;
                $c4ScaleOrNull = null;
                $c4Label       = 'Harga Belum Diatur (nilai netral)';
            } elseif ($linked && $linkedPrice > 0.0) {
                $priceEceran = $linkedPrice;
                $saleUnit    = $linked['sale_unit'] ?? $ing->unit;
                $unitHpp     = (float) (($linked['hpp'] ?? 0.0) > 0.0 ? $linked['hpp'] : ($costPerUnit * $ratio));

                // Jika satuan gudang adalah 'dus' grosir, margin dihitung per kemasan jual (pouch/botol);
                // selain itu dihitung per satuan komoditas dasar berbasis HPP Moving Average (cost_per_unit).
                if (strtolower((string) $ing->unit) === 'dus') {
                    $marginRp  = max(0.0, $priceEceran - $unitHpp);
                    $marginRef = $saleUnit;
                } else {
                    $sellPerBaseUnit = $priceEceran / $ratio;
                    $marginRp        = max(0.0, $sellPerBaseUnit - $costPerUnit);
                    $marginRef       = $ing->unit;
                }

                $marginPct     = $priceEceran > 0.0 ? (($priceEceran - $unitHpp) / $priceEceran) * 100.0 : 0.0;
                $c4ScaleOrNull = $this->mapC4MarginIndex($marginRp);
                $c4Label       = 'Skala ' . $c4ScaleOrNull . '/5 • Rp ' . number_format($marginRp, 0, ',', '.') . '/' . $marginRef;
            } else {
                $priceEceran   = $costPerUnit * 1.25;
                $marginRp      = max(0.0, $priceEceran - $costPerUnit);
                $marginPct     = 20.0;
                $saleUnit      = $ing->unit;
                $c4ScaleOrNull = $this->mapC4MarginIndex($marginRp);
                $c4Label       = 'Skala ' . $c4ScaleOrNull . '/5 • Rp ' . number_format($marginRp, 0, ',', '.') . '/' . $saleUnit;
            }

            $estimatedCost = round($qBeli * $costPerUnit, 0);

            return (object) [
                'id'                      => $ing->id,
                'ingredient_model'        => $ing,
                'linked_menu'             => $linked['menu_model'] ?? null,
                'name'                    => $ing->name,
                'kategori'                => $ing->kategori ?? 'Sayur Segar',
                'image_path'              => $ing->image_path,
                'image_url'               => $ing->image_url,
                'unit'                    => $ing->unit,
                'sale_unit'               => $saleUnit,
                'current_stock'           => $currentStock,
                'minimum_stock'           => $minStock,
                's_target'                => $sTarget,
                's_sisa'                  => $currentStock,
                'q_beli'                  => $qBeli,
                'recommended_restock_qty' => $qBeli,
                'stock_status'            => $status,
                'cost_per_unit'           => $costPerUnit,
                'price_eceran'            => $priceEceran,
                'margin_rp'               => $marginRp,
                'margin_pct'              => round($marginPct, 1),
                'perishability_score'     => $c2Scale,
                'popularity_score'        => $c3Scale,
                'daily_sell_pct'          => $dailySellPct,
                'sold_qty'                => $soldQty,
                'estimated_cost'          => $estimatedCost,
                'is_fifo'                 => (bool) $ing->is_fifo && $currentStock > 0.0,
                'price_unset'             => $priceUnset,
                'fifo_note'               => $ing->fifo_note,
                'bcg_category'            => $linked['category'] ?? 'Puzzle',
                'bcg_category_label'      => $linked['category_label'] ?? 'Potensial (Puzzle)',
                'confidence_score'        => $linked['confidence_score'] ?? 65,
                'c1_raw'                  => (float) $c1Scale,
                'c2_raw'                  => (float) $c2Scale,
                'c3_raw'                  => (float) $c3Scale,
                'c4_raw'                  => $c4ScaleOrNull !== null ? (float) $c4ScaleOrNull : null,
                'c1_label'                => $c1Label,
                'c2_label'                => $c2Label,
                'c3_label'                => $c3Label,
                'c4_label'                => $c4Label,
            ];
        });

        // Tahap A2: Isi C4 komoditas "Harga Belum Diatur" dengan median skala C4 (netral 1–5)
        $pricedC4  = $sawRaw->pluck('c4_raw')->filter(fn ($v) => $v !== null)->values();
        $neutralC4 = $pricedC4->isNotEmpty()
            ? (float) max(1, min(5, (int) round((float) $pricedC4->median())))
            : 3.0;

        $sawRaw = $sawRaw->map(function ($item) use ($neutralC4) {
            if ($item->c4_raw === null) {
                $item->c4_raw = $neutralC4;
            }

            return $item;
        });

        // Tahap B: Nilai Maksimum tiap kriteria Benefit tanpa pembulatan (proteksi Division by Zero)
        $maxC1 = max(1.0, (float) $sawRaw->max('c1_raw'));
        $maxC2 = max(1.0, (float) $sawRaw->max('c2_raw'));
        $maxC3 = max(1.0, (float) $sawRaw->max('c3_raw'));
        $maxC4 = max(1.0, (float) $sawRaw->max('c4_raw'));

        $w1 = (float) $w['c1'];
        $w2 = (float) $w['c2'];
        $w3 = (float) $w['c3'];
        $w4 = (float) $w['c4'];

        // Tahap C: Normalisasi r_ij = x_ij / max(x_ij) & Preferensi V_i = Σ(w_j * r_ij) — FLOATING-POINT PENUH
        $sawItems = $sawRaw->map(function ($item) use ($maxC1, $maxC2, $maxC3, $maxC4, $w1, $w2, $w3, $w4) {
            $r1 = $item->c1_raw / $maxC1;
            $r2 = $item->c2_raw / $maxC2;
            $r3 = $item->c3_raw / $maxC3;
            $r4 = $item->c4_raw / $maxC4;

            $v1 = $r1 * $w1;
            $v2 = $r2 * $w2;
            $v3 = $r3 * $w3;
            $v4 = $r4 * $w4;

            $viExact = $v1 + $v2 + $v3 + $v4;

            $item->r1                  = $r1;
            $item->r2                  = $r2;
            $item->r3                  = $r3;
            $item->r4                  = $r4;
            $item->v1                  = $v1;
            $item->v2                  = $v2;
            $item->v3                  = $v3;
            $item->v4                  = $v4;
            $item->saw_score_raw       = $viExact;
            $item->saw_score_exact     = $viExact;
            $item->saw_score           = round($viExact, 3);
            $item->saw_score_formatted = number_format($viExact, 3, ',', '.');

            return $item;
        })
        ->sort(fn ($a, $b) => $b->saw_score_raw <=> $a->saw_score_raw)
        ->values();

        // Tahap D: Peringkat, Threshold Keputusan + Guardrail FIFO, dan Narasi Saran Aksi Warung
        $sawItems = $sawItems->map(function ($item, int $idx) {
            $rank = $idx + 1;
            $item->rank                   = $rank;
            $item->saw_rank               = $rank;
            $item->peringkat              = $rank;
            $item->estimated_restock_cost = $item->estimated_cost ?? 0.0;

            $decision = $this->resolveDecision(
                $item->saw_score_raw,
                (int) $item->c1_raw,
                (bool) $item->is_fifo
            );

            $item->decision_code     = $decision['code'];
            $item->decision_label    = $decision['label'];
            $item->priority_level    = $decision['priority_level'];
            $item->priority_badge    = '#' . $rank . ' ' . strtoupper($decision['label']);
            $item->card_border       = $decision['card_border'];
            $item->badge_class       = $decision['badge_class'];
            $item->score_badge_class = $decision['score_badge_class'];

            $qtyStr     = $this->formatQty($item->q_beli);
            $currentStr = $this->formatQty($item->current_stock);
            $targetStr  = $this->formatQty($item->s_target);

            $item->saran_aksi = match ($decision['code']) {
                'WAJIB_BELI_SEGERA' => 'Wajib Beli Segera sebanyak ' . $qtyStr . ' ' . $item->unit
                    . ' (Order-Up-To target ' . $targetStr . ' ' . $item->unit . ', sisa ' . $currentStr . ' ' . $item->unit
                    . ') • Kategori BCG: ' . $item->bcg_category . '.',
                'PRIORITAS_TINGGI' => 'Prioritas Tinggi / Siaga Restock sebanyak ' . $qtyStr . ' ' . $item->unit
                    . ' (Order-Up-To target ' . $targetStr . ' ' . $item->unit . ', sisa ' . $currentStr . ' ' . $item->unit . ').'
                    . ($item->is_fifo ? ' ' . ($item->fifo_note ?: 'Dahulukan keluarkan stok sisa kemarin (FIFO).') : ''),
                'TAHAN_BELANJA_FIFO' => 'Tahan Belanja — Habiskan Stok FIFO (' . $currentStr . ' ' . $item->unit . ' tersisa). '
                    . ($item->fifo_note ?: 'Pajang & jual stok sisa kemarin terlebih dahulu di etalase depan sebelum kulakan baru.'),
                'STOK_AMAN_PANTAU' => 'Stok Aman (Pantau / Tunda Beli) — sisa gudang ' . $currentStr . ' ' . $item->unit
                    . ' masih mencukupi operasional harian.',
                default => 'Prioritas Rendah (Belum Perlu Beli) — stok ' . $currentStr . ' ' . $item->unit
                    . ' sangat aman dan daya simpan panjang.',
            };

            return $item;
        });

        return [
            'items'      => $sawItems,
            'max_values' => [
                'c1' => $maxC1,
                'c2' => $maxC2,
                'c3' => $maxC3,
                'c4' => $maxC4,
            ],
        ];
    }

    private function formatQty(float $val): string
    {
        return rtrim(rtrim(number_format($val, 2, ',', '.'), '0'), ',');
    }
}
