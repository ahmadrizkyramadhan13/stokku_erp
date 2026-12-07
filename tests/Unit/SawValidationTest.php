<?php

namespace Tests\Unit;

use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Services\SawService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SawValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Validasi 6 sampel uji artikel ilmiah SINTA 3–4 terhadap SawService aktual
     * (baik via evaluateMatrix maupun via model Eloquent Ingredient + MenuItem di database in-memory).
     */
    public function test_saw_service_matches_six_sinta_manual_samples_and_thresholds(): void
    {
        $sawService = app(SawService::class);

        // 1. Uji via model Eloquent Ingredient + MenuItem di SQLite :memory: (tanpa menyentuh data produksi)
        $samples = [
            [
                'code'                => 'A1',
                'name'                => 'Cabai Keriting Merah',
                'unit'                => 'kg',
                'sale_unit'           => 'ons',
                'ratio'               => 0.1,
                'current_stock'       => 0,      // Habis -> C1 = 3
                'min_stock'           => 3,
                'target_stock'        => 8,      // Q_beli = max(0, 8 - 0) = 8
                'stock_status'        => 'habis',
                'perishability_score' => 3,      // Sayur/Daun <=2 hari -> C2 = 3
                'daily_sell_rate_pct' => 78.0,   // 70–84% -> C3 = 4
                'cost_per_unit'       => 45000,  // HPP Moving Avg Rp45.000/kg
                'price_eceran'        => 6000,   // Rp6.000/ons = Rp60.000/kg -> Margin Rp15.000 (>=10.000) -> C4 = 5
                'is_fifo'             => false,
                'manual_vi'           => 0.960,
                'expected_decision'   => 'Wajib Beli Segera',
                'expected_q_beli'     => 8.0,
            ],
            [
                'code'                => 'A2',
                'name'                => 'Daun Jeruk Purut Segar',
                'unit'                => 'ikat',
                'sale_unit'           => 'ikat',
                'ratio'               => 1.0,
                'current_stock'       => 2,      // Menipis (<= min 5) -> C1 = 2
                'min_stock'           => 5,
                'target_stock'        => 10,     // Q_beli = max(0, 10 - 2) = 8
                'stock_status'        => 'menipis',
                'perishability_score' => 3,      // Sayur/Daun <=2 hari -> C2 = 3
                'daily_sell_rate_pct' => 60.0,   // 50–69% -> C3 = 3
                'cost_per_unit'       => 10000,  // HPP Rp10.000/ikat
                'price_eceran'        => 14000,  // Margin Rp4.000 (Rp3.500–4.999) -> C4 = 3
                'is_fifo'             => false,
                'manual_vi'           => 0.743,
                'expected_decision'   => 'Prioritas Tinggi / Siaga Restock',
                'expected_q_beli'     => 8.0,
            ],
            [
                'code'                => 'A3',
                'name'                => 'Bawang Merah',
                'unit'                => 'kg',
                'sale_unit'           => 'ons',
                'ratio'               => 0.1,
                'current_stock'       => 2.5,    // Menipis (<= min 5) -> C1 = 2
                'min_stock'           => 5,
                'target_stock'        => 15,     // Q_beli = max(0, 15 - 2.5) = 12.5
                'stock_status'        => 'menipis',
                'perishability_score' => 2,      // Umbi 3–7 hari -> C2 = 2
                'daily_sell_rate_pct' => 75.0,   // 70–84% -> C3 = 4
                'cost_per_unit'       => 32000,  // HPP Rp32.000/kg
                'price_eceran'        => 4000,   // Rp4.000/ons = Rp40.000/kg -> Margin Rp8.000 (Rp5.000–9.999) -> C4 = 4
                'is_fifo'             => false,
                'manual_vi'           => 0.713,
                'expected_decision'   => 'Prioritas Tinggi / Siaga Restock',
                'expected_q_beli'     => 12.5,
            ],
            [
                'code'                => 'A4',
                'name'                => 'Jagung Manis (FIFO Aktif)',
                'unit'                => 'kg',
                'sale_unit'           => 'kantong',
                'ratio'               => 0.25,
                'current_stock'       => 7,      // Aman (> min 5) -> C1 = 1
                'min_stock'           => 5,
                'target_stock'        => 12,     // Q_beli = max(0, 12 - 7) = 5
                'stock_status'        => 'aman',
                'perishability_score' => 3,      // Sayur <=2 hari -> C2 = 3
                'daily_sell_rate_pct' => 58.0,   // 50–69% -> C3 = 3
                'cost_per_unit'       => 12000,  // HPP Rp12.000/kg
                'price_eceran'        => 3750,   // Rp3.750/kantong = Rp15.000/kg -> Margin Rp3.000 (Rp2.500–3.499) -> C4 = 2
                'is_fifo'             => true,
                'manual_vi'           => 0.597,
                'expected_decision'   => 'Tahan Belanja — Habiskan Stok FIFO',
                'expected_q_beli'     => 5.0,
            ],
            [
                'code'                => 'A5',
                'name'                => 'Minyak Goreng Kemasan 1L',
                'unit'                => 'pouch',
                'sale_unit'           => 'pouch',
                'ratio'               => 1.0,
                'current_stock'       => 12,     // Aman (> min 5) -> C1 = 1
                'min_stock'           => 5,
                'target_stock'        => 10,     // Q_beli = max(0, 10 - 12) = 0
                'stock_status'        => 'aman',
                'perishability_score' => 1,      // Kering >7 hari -> C2 = 1
                'daily_sell_rate_pct' => 88.0,   // >=85% -> C3 = 5
                'cost_per_unit'       => 15500,  // HPP Rp15.500/pouch
                'price_eceran'        => 18500,  // Margin Rp3.000 (Rp2.500–3.499) -> C4 = 2
                'is_fifo'             => false,
                'manual_vi'           => 0.477,
                'expected_decision'   => 'Stok Aman (Pantau / Tunda Beli)',
                'expected_q_beli'     => 0.0,
            ],
            [
                'code'                => 'A6',
                'name'                => 'Beras Ramos Setra',
                'unit'                => 'kg',
                'sale_unit'           => 'kg',
                'ratio'               => 1.0,
                'current_stock'       => 50,     // Aman (> min 20) -> C1 = 1
                'min_stock'           => 20,
                'target_stock'        => 50,     // Q_beli = max(0, 50 - 50) = 0
                'stock_status'        => 'aman',
                'perishability_score' => 1,      // Kering >7 hari -> C2 = 1
                'daily_sell_rate_pct' => 38.0,   // 30–49% -> C3 = 2
                'cost_per_unit'       => 13000,  // HPP Rp13.000/kg
                'price_eceran'        => 15000,  // Margin Rp2.000 (<Rp2.500) -> C4 = 1
                'is_fifo'             => false,
                'manual_vi'           => 0.327,
                'expected_decision'   => 'Prioritas Rendah (Belum Perlu Beli)',
                'expected_q_beli'     => 0.0,
            ],
        ];

        $eloquentCollection = collect();
        foreach ($samples as $s) {
            $ing = Ingredient::create([
                'name'                    => $s['name'],
                'unit'                    => $s['unit'],
                'kategori'                => 'Sampel Uji SINTA',
                'current_stock'           => $s['current_stock'],
                'min_stock'               => $s['min_stock'],
                'cost_per_unit'           => $s['cost_per_unit'],
                'stock_status'            => $s['stock_status'],
                'perishability_score'     => $s['perishability_score'],
                'popularity_score'        => $sawService->mapC3PopularityIndex($s['daily_sell_rate_pct']),
                'recommended_restock_qty' => $s['target_stock'],
                'is_fifo'                 => $s['is_fifo'],
                'is_active'               => true,
            ]);

            $recipe = Recipe::create([
                'name'        => 'Resep ' . $s['name'],
                'serving_qty' => 1,
            ]);

            RecipeItem::create([
                'recipe_id'     => $recipe->id,
                'ingredient_id' => $ing->id,
                'quantity'      => $s['ratio'],
            ]);

            $menu = MenuItem::create([
                'recipe_id'      => $recipe->id,
                'name'           => $s['name'],
                'category'       => 'Sampel Uji SINTA',
                'sale_unit'      => $s['sale_unit'],
                'current_stock'  => 10,
                'price_eceran'   => $s['price_eceran'],
                'price_reseller' => $s['price_eceran'],
                'price_agen'     => $s['price_eceran'],
                'is_active'      => true,
            ]);
            $menu->syncHpp();

            $ing->load('recipeItems.recipe.menuItem');
            $ing->setAttribute('daily_sell_rate_pct', $s['daily_sell_rate_pct']);
            $eloquentCollection->push($ing);
        }

        $result = $sawService->evaluateIngredients($eloquentCollection);
        $ranked = $result['items'];

        $this->assertCount(6, $ranked);

        foreach ($samples as $idx => $expected) {
            $actual = $ranked[$idx];
            $this->assertSame($expected['name'], $actual->name);
            $this->assertSame($idx + 1, $actual->rank);
            $this->assertEqualsWithDelta($expected['manual_vi'], $actual->saw_score, 0.0001);
            $this->assertSame($expected['expected_decision'], $actual->decision_label);
            $this->assertEqualsWithDelta($expected['expected_q_beli'], $actual->q_beli, 0.0001);
        }
    }
}
