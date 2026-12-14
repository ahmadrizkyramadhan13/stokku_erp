<?php

namespace Tests\Feature;

use App\Models\DailySale;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\WaReportLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class StokkuBlackBoxTest extends TestCase
{
    use RefreshDatabase;

    private function seedSampleCommodity(array $overrides = []): array
    {
        $supplier = Supplier::firstOrCreate(
            ['name' => 'Pasar Induk Uji'],
            ['is_active' => true, 'phone' => '08123456789', 'address' => 'Pasar Induk']
        );

        $ing = Ingredient::create(array_merge([
            'name'                    => 'Cabai Keriting Merah',
            'unit'                    => 'kg',
            'kategori'                => 'Bumbu Dapur & Rempah',
            'current_stock'           => 5,
            'min_stock'               => 3,
            'cost_per_unit'           => 40000,
            'supplier_id'             => $supplier->id,
            'stock_status'            => 'aman',
            'perishability_score'     => 3,
            'popularity_score'        => 4,
            'recommended_restock_qty' => 10,
            'is_fifo'                 => false,
            'is_active'               => true,
        ], collect($overrides)->except(['ratio', 'sale_unit', 'price_eceran'])->all()));

        $recipe = Recipe::create([
            'name'        => 'Kemas ' . $ing->name,
            'serving_qty' => 1,
        ]);

        RecipeItem::create([
            'recipe_id'     => $recipe->id,
            'ingredient_id' => $ing->id,
            'quantity'      => $overrides['ratio'] ?? 0.1,
        ]);

        $price = $overrides['price_eceran'] ?? 6000;
        $menu = MenuItem::create([
            'recipe_id'      => $recipe->id,
            'name'           => $ing->name,
            'category'       => $ing->kategori,
            'sale_unit'      => $overrides['sale_unit'] ?? 'ons',
            'current_stock'  => 50,
            'price_eceran'   => $price,
            'price_reseller' => $price,
            'price_agen'     => $price,
            'is_active'      => true,
        ]);
        $menu->syncHpp();

        return [$ing, $menu, $supplier];
    }

    public function test_blackbox_scenarios_end_to_end(): void
    {
        Http::fake([
            '*' => Http::response([
                'candidates' => [[
                    'content' => ['parts' => [['text' => 'Rekomendasi alokasi belanja AI berhasil disusun.']]],
                ]],
            ], 200),
        ]);

        $owner = User::factory()->create(['role' => 'admin', 'name' => 'Owner Adhi Jaya']);
        $staf  = User::factory()->create(['role' => 'gudang', 'name' => 'Staf Gudang']);

        [$cabai, $menuCabai, $supplier] = $this->seedSampleCommodity();
        [$jagung] = $this->seedSampleCommodity([
            'name'                    => 'Jagung Manis',
            'kategori'                => 'Sayur & Buah Segar',
            'current_stock'           => 7,
            'min_stock'               => 5,
            'cost_per_unit'           => 12000,
            'stock_status'            => 'aman',
            'perishability_score'     => 3,
            'popularity_score'        => 3,
            'recommended_restock_qty' => 12,
            'is_fifo'                 => true,
            'ratio'                   => 0.25,
            'sale_unit'               => 'kantong',
            'price_eceran'            => 3750,
        ]);
        $this->seedSampleCommodity([
            'name'                    => 'Minyak Goreng Kemasan 1L',
            'unit'                    => 'pouch',
            'kategori'                => 'Minyak, Saus & Kecap',
            'current_stock'           => 12,
            'min_stock'               => 5,
            'cost_per_unit'           => 15500,
            'stock_status'            => 'aman',
            'perishability_score'     => 1,
            'popularity_score'        => 5,
            'recommended_restock_qty' => 10,
            'is_fifo'                 => false,
            'ratio'                   => 1.0,
            'sale_unit'               => 'pouch',
            'price_eceran'            => 18500,
        ]);

        // 1 & 2. Otorisasi Role: Staf ditolak masuk /reports & /spk/export-pdf, Owner diizinkan
        $this->actingAs($staf)->get('/reports')->assertRedirect('/dashboard');
        $this->actingAs($staf)->get('/spk/export-pdf')->assertRedirect('/dashboard');
        $this->actingAs($owner)->get('/reports')->assertOk();

        // 3. Dashboard Ringkasan Owner vs Staf
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('TOTAL OMZET WARUNG');
        $this->actingAs($staf)->get('/dashboard')->assertOk()->assertSee('RINGKASAN TUGAS');

        // 4. Update Status Stok 1-Tap Karyawan -> Habis (stok=0, auto-rekap penjualan harian)
        $this->actingAs($staf)
            ->postJson("/inventory/materials/{$cabai->id}/quick-status", ['stock_status' => 'habis'])
            ->assertOk()
            ->assertJsonPath('stock_status', 'habis')
            ->assertJsonPath('current_stock', 0);
        $this->assertGreaterThan(0, DailySale::count());

        // 5. Quick AI Natural Text Status Parser
        $this->actingAs($staf)
            ->postJson('/inventory/materials/quick-ai-status', ['prompt' => 'jagung manis menipis'])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSame('menipis', $jagung->fresh()->stock_status);

        // 6. Kulakan Baru pada barang bersisa -> Moving Average HPP & Auto-Flag FIFO
        $this->actingAs($owner)
            ->postJson('/purchases', [
                'supplier_id' => $supplier->id,
                'items'       => [[
                    'ingredient_id' => $jagung->id,
                    'quantity'      => 5,
                    'subtotal'      => 70000, // Rp14.000/kg
                ]],
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
        $jagungFresh = $jagung->fresh();
        $this->assertTrue($jagungFresh->is_fifo);
        $this->assertSame('aman', $jagungFresh->stock_status);

        // 7 & 8. Halaman SPK SAW + Guardrail FIFO + Order-Up-To
        $this->actingAs($owner)
            ->get('/spk')
            ->assertOk()
            ->assertSee('Cabai Keriting Merah')
            ->assertSee('Tahan Belanja');

        // 9. Ekstraksi Nota Belanja Pasar (Fallback Regex / AI Parser)
        $this->actingAs($staf)
            ->postJson('/purchases/parse', [
                'note_text' => 'Beli cabai keriting 8kg 360000',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        // 10. Pencatatan Barang Keluar (/pos) & Pemotongan Stok Konversi Resep
        // Restock cabai dulu agar stok cukup dikeluarkan
        $cabai->update(['current_stock' => 2, 'stock_status' => 'menipis']);
        $menuCabai->update(['current_stock' => 20]);
        $this->actingAs($staf)
            ->post('/pos', [
                'buyer_type' => 'Eceran',
                'cart'       => json_encode([['id' => $menuCabai->id, 'qty' => 5]]),
            ])
            ->assertRedirect(route('pos.index'));
        $this->assertEqualsWithDelta(1.5, (float) $cabai->fresh()->current_stock, 0.01);

        // 11. Koreksi Fisik Barang Busuk/Susut -> Masuk ke tabel expenses
        $this->actingAs($staf)
            ->postJson('/inventory/opname', [
                'ingredient_id' => $cabai->id,
                'actual_stock'  => 1.0,
                'reason'        => 'Cabai layu dan busuk di keranjang bawah',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertTrue(Expense::where('category', 'Barang Busuk/Susut')->exists());

        // 12. Pengiriman Rekap WA Tutup Warung & AI Smart Restock
        $this->actingAs($staf)
            ->postJson('/wa-report/send', ['target_phone' => '081234567890'])
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->assertSame(1, WaReportLog::count());

        $this->actingAs($owner)
            ->postJson('/spk/ai-recommendation', ['budget_modal' => 750000, 'days' => 30])
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_materials_endpoints_support_subfolder_base_url_and_ajax_actions(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'name' => 'Owner Subfolder']);
        [$cabai] = $this->seedSampleCommodity();

        $subfolderServer = [
            'SCRIPT_NAME'     => '/magang1/stokku_erp/index.php',
            'SCRIPT_FILENAME' => public_path('index.php'),
            'PHP_SELF'        => '/magang1/stokku_erp/index.php',
        ];

        $html = $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->get('http://localhost/magang1/stokku_erp/inventory/materials')
            ->assertOk()
            ->getContent();

        $normalizedHtml = str_replace('\/', '/', stripslashes($html));
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/materials/__ID__/quick-status', $normalizedHtml);
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/materials/reset-aman', $normalizedHtml);
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/purchase', $normalizedHtml);
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/opname', $normalizedHtml);
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/materials/__ID__/update', $normalizedHtml);
        $this->assertStringContainsString('/magang1/stokku_erp/inventory/materials/__ID__', $normalizedHtml);
        $this->assertStringContainsString("credentials: 'same-origin'", $html);
        $this->assertStringContainsString("'X-CSRF-TOKEN'", $html);
        $this->assertStringNotContainsString('`/inventory/materials/', $html);

        // Uji seluruh endpoint aksi halaman Cek & Update Stok pada subfolder /magang1/stokku_erp
        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->postJson("http://localhost/magang1/stokku_erp/inventory/materials/{$cabai->id}/quick-status", ['stock_status' => 'menipis'])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('stock_status', 'menipis');

        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->postJson('http://localhost/magang1/stokku_erp/inventory/materials/reset-aman')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->postJson('http://localhost/magang1/stokku_erp/inventory/purchase', [
                'ingredient_id' => $cabai->id,
                'quantity'      => 4,
                'total_price'   => 160000,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->postJson('http://localhost/magang1/stokku_erp/inventory/opname', [
                'ingredient_id' => $cabai->id,
                'actual_stock'  => 6,
                'reason'        => 'Penyesuaian stok fisik di rak',
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->postJson("http://localhost/magang1/stokku_erp/inventory/materials/{$cabai->id}/update", [
                'name'            => 'Cabai Keriting Merah Super',
                'kategori'        => 'Bumbu Dapur & Rempah',
                'unit'            => 'kg',
                'current_stock'   => 6,
                'min_stock'       => 3,
                'cost_per_unit'   => 40000,
                'price_eceran'    => 6500,
                'shelf_life_days' => 2,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('name', 'Cabai Keriting Merah Super');

        $this->actingAs($owner)
            ->withServerVariables($subfolderServer)
            ->deleteJson("http://localhost/magang1/stokku_erp/inventory/materials/{$cabai->id}")
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_wave1_security_rbac_and_secret_hardening(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'name' => 'Owner Utama']);
        $staf  = User::factory()->create(['role' => 'gudang', 'name' => 'Karyawan Gudang']);

        [$cabai, $menuCabai, $supplier] = $this->seedSampleCommodity();
        $recipe = $menuCabai->recipe;

        // Buat 1 nota kulakan oleh Owner
        $this->actingAs($owner)
            ->postJson('/purchases', [
                'supplier_id' => $supplier->id,
                'items'       => [[
                    'ingredient_id' => $cabai->id,
                    'quantity'      => 5,
                    'subtotal'      => 200000,
                ]],
            ])
            ->assertOk();
        $purchaseId = \App\Models\Purchase::latest('id')->value('id');

        // 1. RBAC PurchaseController: Staf ditolak 403 pada rincian, edit biaya, PDF, dan ubah harga jual
        $this->actingAs($staf)->getJson("/purchases/{$purchaseId}/detail")->assertForbidden();
        $this->actingAs($staf)->patchJson("/purchases/{$purchaseId}/costs", [
            'operational_cost'  => 15000,
            'shrinkage_percent' => 5,
        ])->assertForbidden();
        $this->actingAs($staf)->get("/purchases/{$purchaseId}/pdf")->assertForbidden();
        $this->actingAs($staf)->postJson('/purchases/update-price', [
            'ingredient_id' => $cabai->id,
            'new_price'     => 1000,
        ])->assertForbidden();

        // Owner diizinkan
        $this->actingAs($owner)->getJson("/purchases/{$purchaseId}/detail")->assertOk();

        // 2. RBAC InventoryController, RecipeController, AnalysisController, SpkController::aiRecommendRestock
        $this->actingAs($staf)->postJson('/inventory/materials/reset-aman')->assertForbidden();
        $this->actingAs($staf)->post('/inventory/materials', [
            'name'          => 'Barang Ilegal',
            'kategori'      => 'Sembako & Bahan Pokok',
            'unit'          => 'kg',
            'current_stock' => 10,
        ])->assertForbidden();
        $this->actingAs($staf)->postJson("/inventory/materials/{$cabai->id}/update", [
            'name'          => 'Ubah Ilegal',
            'kategori'      => 'Bumbu Dapur & Rempah',
            'unit'          => 'kg',
            'current_stock' => 5,
            'min_stock'     => 2,
        ])->assertForbidden();
        $this->actingAs($staf)->deleteJson("/inventory/materials/{$cabai->id}")->assertForbidden();

        $this->actingAs($staf)->get('/recipe')->assertForbidden();
        $this->actingAs($staf)->post('/recipe', [])->assertForbidden();
        $this->actingAs($staf)->get("/recipe/{$recipe->id}/edit")->assertForbidden();
        $this->actingAs($staf)->put("/recipe/{$recipe->id}", [])->assertForbidden();
        $this->actingAs($staf)->delete("/recipe/{$recipe->id}")->assertForbidden();

        $this->actingAs($staf)->get('/analysis/klasifikasi')->assertForbidden();
        $this->actingAs($staf)->postJson('/analysis/ai-bcg')->assertForbidden();
        $this->actingAs($staf)->get('/analysis/prediksi')->assertForbidden();
        $this->actingAs($staf)->postJson('/analysis/ai-prediksi')->assertForbidden();
        $this->actingAs($staf)->postJson('/spk/ai-recommendation', ['budget_modal' => 500000])->assertForbidden();

        // 3. Respons JSON Staf tidak membocorkan cost_per_unit / old_hpp
        $parseRes = $this->actingAs($staf)
            ->postJson('/purchases/parse', ['note_text' => 'Beli cabai keriting 4kg 160000'])
            ->assertOk()
            ->json();
        $this->assertArrayNotHasKey('old_hpp', $parseRes['items'][0] ?? []);
        $this->assertArrayNotHasKey('new_hpp', $parseRes['items'][0] ?? []);
        $this->assertArrayNotHasKey('cost_per_unit', $parseRes['items'][0] ?? []);

        $quickPurRes = $this->actingAs($staf)
            ->postJson('/inventory/purchase', [
                'ingredient_id' => $cabai->id,
                'quantity'      => 2,
                'total_price'   => 80000,
            ])
            ->assertOk()
            ->json();
        $this->assertArrayNotHasKey('cost_per_unit', $quickPurRes);

        // 4. Validasi receipt_path menolak path traversal / file tidak valid
        $this->actingAs($owner)
            ->postJson('/purchases', [
                'supplier_id'  => $supplier->id,
                'receipt_path' => '../.env',
                'items'        => [[
                    'ingredient_id' => $cabai->id,
                    'quantity'      => 2,
                    'subtotal'      => 80000,
                ]],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['receipt_path']);

        // 5. GeminiService mengirim header x-goog-api-key tanpa ?key= di URL & menyamarkan exception
        config(['services.gemini.key' => 'AIzaSySecretUnitTestKey123456789']);
        Http::fake(function (\Illuminate\Http\Client\Request $req) {
            $this->assertStringNotContainsString('key=', $req->url());
            $this->assertSame('AIzaSySecretUnitTestKey123456789', $req->header('x-goog-api-key')[0] ?? null);
            throw new \RuntimeException('cURL timeout to ' . $req->url() . '?key=AIzaSySecretUnitTestKey123456789');
        });

        $gemini = new \App\Services\GeminiService();
        $reply = $gemini->chatAssistant('Halo Falah', ['is_owner' => false]);
        $this->assertStringNotContainsString('AIzaSySecretUnitTestKey123456789', $reply);
        $this->assertStringNotContainsString('GEMINI_API_KEY', $reply);

        // 6. Role User dengan nilai 'owner' dikenali di POS dan 'role' tidak mass-assignable
        $this->actingAs($owner)->get('/pos')->assertOk();
        $massUser = new User();
        $massUser->fill([
            'name'     => 'Staf Baru',
            'email'    => 'stafbaru@adhijaya.com',
            'password' => 'Secret123!',
            'role'     => 'admin',
        ]);
        $this->assertNull($massUser->role);
    }

    public function test_wave2_calculations_pos_stock_and_reset_aman(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'name' => 'Owner Wave2']);
        $staf  = User::factory()->create(['role' => 'gudang', 'name' => 'Staf Wave2']);

        // 1. POS menolak stok tidak cukup & tidak menciptakan phantom stock saat bahan < 1 porsi
        [$jagung, $menuJagung, $supplier] = $this->seedSampleCommodity([
            'name'          => 'Jagung Manis Uji',
            'current_stock' => 0.05, // rasio 0.25 kg -> production_capacity = 0
            'min_stock'     => 2,
            'stock_status'  => 'menipis',
            'ratio'         => 0.25,
            'sale_unit'     => 'kantong',
            'price_eceran'  => 5000,
        ]);
        $menuJagung->update(['current_stock' => 0]);

        // GET /pos tidak boleh memutasi current_stock menjadi 1 (phantom stock)
        $this->actingAs($staf)->get('/pos')->assertOk();
        $this->assertSame(0, (int) $menuJagung->fresh()->current_stock);

        // POST /pos dengan qty = 1 harus ditolak dan tidak membuat DailySale
        $salesBefore = DailySale::count();
        $this->actingAs($staf)
            ->post('/pos', [
                'buyer_type' => 'Eceran',
                'cart'       => json_encode([['id' => $menuJagung->id, 'qty' => 1]]),
            ])
            ->assertSessionHas('error');
        $this->assertSame($salesBefore, DailySale::count());
        $this->assertSame(0, (int) $menuJagung->fresh()->current_stock);

        // 2. resetAllAman() menaikkan current_stock & tetap AMAN setelah GET /inventory/materials
        $jagung->update(['current_stock' => 0, 'min_stock' => 3, 'stock_status' => 'habis']);
        $this->actingAs($owner)
            ->postJson('/inventory/materials/reset-aman')
            ->assertOk()
            ->assertJsonPath('success', true);
        $this->actingAs($owner)->get('/inventory/materials')->assertOk();
        $jagungAfter = $jagung->fresh();
        $this->assertSame('aman', $jagungAfter->stock_status);
        $this->assertGreaterThan((float) $jagungAfter->min_stock, (float) $jagungAfter->current_stock);

        // 3. purchases.operational_cost ikut mengurangi Laba Bersih Global di Dashboard & Laporan
        DailySale::create([
            'user_id'        => $owner->id,
            'sale_date'      => now()->toDateString(),
            'payment_method' => 'Tunai',
            'total_revenue'  => 500000,
            'total_hpp'      => 300000,
            'gross_profit'   => 200000,
        ]);
        \App\Models\Purchase::create([
            'user_id'          => $owner->id,
            'supplier_id'      => $supplier->id,
            'purchase_date'    => now()->toDateString(),
            'total_amount'     => 200000,
            'operational_cost' => 25000,
            'payment_method'   => 'Tunai',
        ]);

        // Laba Bersih = 500.000 - (200.000 + 25.000) = 275.000
        $dashRes = $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->assertEquals(275000.0, (float) $dashRes->viewData('kpi')['profit']);

        $repRes = $this->actingAs($owner)->get('/reports')->assertOk();
        $this->assertEquals(275000.0, (float) $repRes->viewData('todayNetProfit'));

        // 4. Validasi JSON negatif pada RecipeController ditolak 422
        $this->actingAs($owner)
            ->postJson('/recipe', [
                'name'           => 'Test Invalid Resep',
                'category'       => 'Hasil Bumi & Bumbu',
                'price_eceran'   => 5000,
                'price_reseller' => 4500,
                'price_agen'     => 4000,
                'packaging_cost' => 0,
                'overhead_cost'  => 0,
                'ingredients'    => json_encode([['ingredient_id' => $jagung->id, 'quantity' => -2]]),
            ])
            ->assertStatus(422);
    }
}
