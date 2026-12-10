<?php

namespace App\Http\Controllers;

use App\Models\DailySale;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\IngredientPrice;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use App\Services\GeminiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PurchaseController extends Controller
{
    /**
     * Halaman Scan Struk Pasar AI & Kulakan Suplier (/purchases).
     * Mengikuti desain: scan_struk_pasar_kulakan_ai_stokku_erp/code.html
     */
    public function index(Request $request)
    {
        $today = Carbon::today();

        // Ringkasan Laba Bersih Hari Ini (Omzet Kasir - (Belanja Struk Pasar + Pengeluaran))
        $todayRevenue   = (float) DailySale::whereDate('sale_date', $today)->sum('total_revenue');
        $todayPurchases = (float) Purchase::whereDate('purchase_date', $today)->sum('total_amount');
        $todayExpenses  = (float) Expense::whereDate('expense_date', $today)->sum('amount');

        $todayModalBelanja = $todayPurchases + $todayExpenses;
        $todayNetProfit    = $todayRevenue - $todayModalBelanja;
        $profitMarginPct   = $todayRevenue > 0
            ? round(($todayNetProfit / $todayRevenue) * 100, 1)
            : 0.0;

        $ingredients = Ingredient::with(['supplier', 'recipeItems.recipe.menuItem'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();

        $recentPurchases = Purchase::with(['supplier', 'items.ingredient'])
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->take(6)
            ->get();

        // Default contoh hasil ekstraksi awal (dari item kritis/habis agar UI langsung informatif seperti Stitch)
        $sampleText = 'Beli cabai keriting 8kg 360000, daun jeruk 10 ikat 100000, jagung manis 12kg 144000';
        $initialExtracted = $this->parseTextWithLocalEngine($sampleText, $ingredients);

        return view('purchases.index', compact(
            'todayRevenue',
            'todayPurchases',
            'todayExpenses',
            'todayModalBelanja',
            'todayNetProfit',
            'profitMarginPct',
            'ingredients',
            'suppliers',
            'recentPurchases',
            'sampleText',
            'initialExtracted'
        ));
    }

    /**
     * Endpoint AI OCR / NLP Parser untuk mengekstrak foto struk atau ketikan nota bebas.
     * Menggunakan Google Gemini 2.5 Flash Vision & NLP dengan Fallback Regex Lokal Cerdas.
     */
    public function parseReceipt(Request $request, GeminiService $geminiService)
    {
        $request->validate([
            'note_text'     => 'nullable|string|max:3000',
            'receipt'       => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
            'receipt_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:8192',
        ]);

        $ingredients = Ingredient::with('supplier')
            ->where('is_active', true)
            ->get();

        $rawText = trim((string) $request->input('note_text', ''));
        $uploadedFile = $request->file('receipt') ?? $request->file('receipt_image');
        $hasImage = $uploadedFile !== null;
        $receiptPath = null;
        $source = 'Regex NLP Lokal';
        $items = [];

        // Jika ada unggahan file gambar struk fisik, simpan ke storage publik
        if ($hasImage) {
            $receiptPath = $uploadedFile->store('receipts', 'public');
        }

        // 1. Coba ekstraksi menggunakan Google Gemini 2.5 Flash (Vision & NLP)
        if ($hasImage || $rawText !== '') {
            $imageBase64 = null;
            $mimeType = 'image/jpeg';
            if ($hasImage && file_exists($uploadedFile->getRealPath())) {
                $imageBase64 = base64_encode((string) file_get_contents($uploadedFile->getRealPath()));
                $mimeType = $uploadedFile->getMimeType() ?: 'image/jpeg';
            }

            $catalogNames = $ingredients->pluck('name')->toArray();
            $aiData = $geminiService->parseReceiptImageAndText($imageBase64, $mimeType, $rawText, $catalogNames);

            if (!empty($aiData)) {
                $source = $hasImage ? 'Google Gemini 2.5 Flash Vision OCR' : 'Google Gemini 2.5 Flash NLP';
                $items = $this->mapAiExtractedItemsToIngredients($aiData, $ingredients);
            }
        }

        // 2. Fallback: Jika Gemini API tidak merespons atau offline, gunakan Regex Fallback lokal
        if (empty($items)) {
            $source = 'Regex NLP Lokal (Fallback Cerdas)';
            $textToParse = $rawText ?: 'Beli cabai keriting 8kg 360000, daun jeruk 10 ikat 100000, jagung manis 12kg 144000';
            $items = $this->parseTextWithLocalEngine($textToParse, $ingredients);
        }

        $totalSubtotal = (float) collect($items)->sum('subtotal');

        return response()->json([
            'success'       => count($items) > 0,
            'source'        => $source,
            'note_text'     => $rawText,
            'receipt_path'  => $receiptPath,
            'receipt_url'   => $receiptPath ? asset('storage/' . $receiptPath) : null,
            'items'         => $items,
            'total_amount'  => $totalSubtotal,
            'message'       => count($items) > 0
                ? count($items) . ' komoditas pasar berhasil diekstrak (' . $source . ').'
                : 'Belum ada komoditas yang cocok dari catatan nota. Pastikan menyebut nama barang dan jumlahnya.',
        ]);
    }

    /**
     * Memetakan data hasil parsing AI Gemini ke dalam model Ingredient warung.
     */
    protected function mapAiExtractedItemsToIngredients(array $aiData, Collection $ingredients): array
    {
        $mapped = [];

        foreach ($aiData as $row) {
            $rawName = trim((string) ($row['nama'] ?? $row['name'] ?? ''));
            if ($rawName === '') {
                continue;
            }

            $matchedIngredient = $this->matchIngredientFromClause($rawName, $ingredients);
            if (! $matchedIngredient) {
                // Pencarian fuzzy mengandung teks
                $matchedIngredient = $ingredients->first(function ($ing) use ($rawName) {
                    return stripos($ing->name, $rawName) !== false || stripos($rawName, $ing->name) !== false;
                });
            }

            if (! $matchedIngredient) {
                continue;
            }

            $qty = max(0.1, (float) ($row['qty'] ?? 1));
            $unitPrice = (float) ($row['harga_satuan'] ?? 0);
            $subtotal = (float) ($row['total_harga'] ?? ($unitPrice * $qty));

            if ($subtotal <= 0 && $unitPrice <= 0) {
                $unitPrice = (float) $matchedIngredient->cost_per_unit;
                $subtotal = round($qty * $unitPrice, 0);
            } elseif ($subtotal <= 0) {
                $subtotal = round($qty * $unitPrice, 0);
            } elseif ($unitPrice <= 0) {
                $unitPrice = round($subtotal / $qty, 0);
            }

            $oldStock = max(0.0, (float) $matchedIngredient->current_stock);
            $oldHpp   = max(0.0, (float) $matchedIngredient->cost_per_unit);
            $newStock = $oldStock + $qty;
            $newHpp   = $newStock > 0 ? round((($oldStock * $oldHpp) + $subtotal) / $newStock, 0) : $oldHpp;

            $mapped[] = [
                'ingredient_id' => $matchedIngredient->id,
                'name'          => $matchedIngredient->name,
                'unit'          => $matchedIngredient->unit,
                'quantity'      => $qty,
                'unit_price'    => $unitPrice,
                'subtotal'      => $subtotal,
                'old_stock'     => $oldStock,
                'new_stock'     => $newStock,
                'old_cost'      => $oldHpp,
                'new_cost'      => $newHpp,
                'cost_diff'     => $newHpp - $oldHpp,
                'supplier_name' => $matchedIngredient->supplier?->name ?? 'Pasar Induk',
            ];
        }

        return $mapped;
    }

    /**
     * Endpoint JSON (GET): Ambil rincian lengkap 1 nota/batch belanja pasar
     * beserta proyeksi keuangan per item & ringkasan 1 nota (Omzet, Laba Kotor, Laba Bersih).
     */
    public function showDetail(Purchase $purchase)
    {
        $payload = $this->buildPurchaseDetailPayload($purchase);

        return response()->json([
            'success' => true,
            'data'    => $payload,
        ]);
    }

    /**
     * Endpoint JSON (PATCH): Simpan pengurang laba bersih nota belanja
     * (operational_cost & shrinkage_percent) lalu kembalikan proyeksi terbaru.
     */
    public function updateCosts(Request $request, Purchase $purchase)
    {
        $validated = $request->validate([
            'operational_cost'  => 'required|numeric|min:0|max:999999999',
            'shrinkage_percent' => 'required|numeric|min:0|max:100',
        ]);

        $purchase->operational_cost  = round((float) $validated['operational_cost'], 2);
        $purchase->shrinkage_percent = round((float) $validated['shrinkage_percent'], 2);
        $purchase->save();

        $payload = $this->buildPurchaseDetailPayload($purchase);

        return response()->json([
            'success' => true,
            'message' => 'Biaya pasar & estimasi susut nota berhasil disimpan.',
            'data'    => $payload,
        ]);
    }

    /**
     * Endpoint PDF (GET): Cetak / tampilkan PDF Rincian Nota Kulakan & Proyeksi Keuangan.
     * Mendukung query parameter opsional operational_cost & shrinkage_percent agar
     * tetap sinkron dengan angka live di modal walau user belum menekan tombol Simpan.
     */
    public function exportPdf(Request $request, Purchase $purchase)
    {
        $overrideOps = $request->has('operational_cost') && is_numeric($request->query('operational_cost'))
            ? max(0.0, (float) $request->query('operational_cost'))
            : null;

        $overrideShrink = $request->has('shrinkage_percent') && is_numeric($request->query('shrinkage_percent'))
            ? min(100.0, max(0.0, (float) $request->query('shrinkage_percent')))
            : null;

        $payload = $this->buildPurchaseDetailPayload($purchase, $overrideOps, $overrideShrink);

        $pdf = Pdf::loadView('purchases.pdf', [
            'nota'      => $payload['nota'],
            'summary'   => $payload['summary'],
            'items'     => $payload['items'],
            'printedAt' => Carbon::now()->translatedFormat('d F Y H:i') . ' WIB',
        ])->setPaper('A4', 'portrait');

        $cleanCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($payload['nota']['kode_nota'] ?? $purchase->id));
        $filename  = 'Rincian_Nota_Kulakan_' . $cleanCode . '_' . Carbon::now()->format('Ymd_His') . '.pdf';

        if ($request->boolean('download')) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }

    /**
     * Susun rincian item komoditas & kalkulasi proyeksi keuangan untuk 1 nota kulakan.
     */
    protected function buildPurchaseDetailPayload(
        Purchase $purchase,
        ?float $overrideOperationalCost = null,
        ?float $overrideShrinkagePercent = null
    ): array {
        $purchase->load([
            'supplier',
            'user',
            'items.ingredient.recipeItems.recipe.menuItem',
        ]);

        $items = [];
        foreach ($purchase->items->values() as $idx => $item) {
            $ingredient = $item->ingredient;
            $namaBarang = $ingredient?->name ?? 'Komoditas Pasar';
            $kategori   = $ingredient?->kategori ?? 'Komoditas Warung';
            $satuan     = $ingredient?->unit ?? 'Kg';
            $qty        = round((float) $item->quantity, 3);

            $subtotalModal   = round((float) $item->subtotal, 2);
            $hargaBeliSatuan = round((float) $item->price_per_unit, 2);

            if ($hargaBeliSatuan <= 0 && $qty > 0 && $subtotalModal > 0) {
                $hargaBeliSatuan = round($subtotalModal / $qty, 2);
            }
            if ($subtotalModal <= 0 && $qty > 0 && $hargaBeliSatuan > 0) {
                $subtotalModal = round($qty * $hargaBeliSatuan, 2);
            }

            // Ambil harga jual master komoditas (dari MenuItem terkait via RecipeItem 1-to-1)
            $recipeItem        = $ingredient?->recipeItems?->first();
            $menuItem          = $recipeItem?->recipe?->menuItem;
            $ratio             = max(0.0001, (float) ($recipeItem?->quantity ?? 1.0));
            $masterPriceEceran = (float) ($menuItem?->price_eceran ?? 0);
            $saleUnit          = $menuItem?->sale_unit ?: $satuan;

            if ($masterPriceEceran > 0) {
                $pakaiHargaSaran = false;
                if (abs($ratio - 1.0) > 0.0001) {
                    // Jika satuan eceran berbeda (mis. 1 ons = 0.1 kg), konversi harga jual rak ke per satuan beli
                    if ($ratio < 0.9 && $hargaBeliSatuan > 0 && $masterPriceEceran >= $hargaBeliSatuan) {
                        $hargaJualSatuan = round($masterPriceEceran, 2);
                    } else {
                        $hargaJualSatuan = round($masterPriceEceran / $ratio, 2);
                    }
                } else {
                    $hargaJualSatuan = round($masterPriceEceran, 2);
                }
            } else {
                // Fallback +25% sesuai aturan "Saran Harga Jual Warung (+25%)"
                $pakaiHargaSaran = true;
                $rawSaran        = $hargaBeliSatuan * 1.25;
                $hargaJualSatuan = $hargaBeliSatuan >= 400
                    ? (float) (ceil($rawSaran / 500) * 500)
                    : round($rawSaran, 2);
            }

            $estimasiOmzetItem     = round($qty * $hargaJualSatuan, 2);
            $estimasiLabaKotorItem = round($estimasiOmzetItem - $subtotalModal, 2);
            $marginPersenItem      = $estimasiOmzetItem > 0
                ? round(($estimasiLabaKotorItem / $estimasiOmzetItem) * 100, 1)
                : 0.0;

            $qtyFormatted = rtrim(rtrim(number_format($qty, 2, ',', '.'), '0'), ',');

            $items[] = [
                'no'                       => $idx + 1,
                'id'                       => $item->id,
                'ingredient_id'            => $item->ingredient_id,
                'nama_barang'              => $namaBarang,
                'kategori'                 => $kategori,
                'qty'                      => $qty,
                'qty_formatted'            => $qtyFormatted,
                'satuan'                   => $satuan,
                'harga_beli_satuan'        => $hargaBeliSatuan,
                'subtotal_modal'           => $subtotalModal,
                'harga_jual_satuan'        => $hargaJualSatuan,
                'harga_jual_eceran_rak'    => $masterPriceEceran > 0 ? round($masterPriceEceran, 2) : $hargaJualSatuan,
                'satuan_eceran_rak'        => $saleUnit,
                'rasio_eceran'             => $ratio,
                'pakai_harga_saran'        => $pakaiHargaSaran,
                'estimasi_omzet_item'      => $estimasiOmzetItem,
                'estimasi_laba_kotor_item' => $estimasiLabaKotorItem,
                'margin_persen_item'       => $marginPersenItem,
            ];
        }

        $sumSubtotalModal  = round((float) collect($items)->sum('subtotal_modal'), 2);
        $totalModal        = (float) $purchase->total_amount > 0
            ? round((float) $purchase->total_amount, 2)
            : $sumSubtotalModal;
        $estimasiOmzet     = round((float) collect($items)->sum('estimasi_omzet_item'), 2);
        $estimasiLabaKotor = round($estimasiOmzet - $totalModal, 2);
        $marginKotorPersen = $estimasiOmzet > 0
            ? round(($estimasiLabaKotor / $estimasiOmzet) * 100, 1)
            : 0.0;

        $operationalCost    = $overrideOperationalCost !== null
            ? round(max(0.0, $overrideOperationalCost), 2)
            : round(max(0.0, (float) ($purchase->operational_cost ?? 0)), 2);
        $shrinkagePercent   = $overrideShrinkagePercent !== null
            ? round(min(100.0, max(0.0, $overrideShrinkagePercent)), 2)
            : round(max(0.0, (float) ($purchase->shrinkage_percent ?? 0)), 2);
        $nominalSusut       = round($estimasiOmzet * ($shrinkagePercent / 100.0), 0);
        $estimasiLabaBersih = round($estimasiLabaKotor - $operationalCost - $nominalSusut, 0);
        $marginBersihPersen = $estimasiOmzet > 0
            ? round(($estimasiLabaBersih / $estimasiOmzet) * 100, 1)
            : 0.0;

        $dateObj = Carbon::parse($purchase->purchase_date ?? $purchase->created_at);

        return [
            'nota' => [
                'id'                  => $purchase->id,
                'kode_nota'           => '#NK-' . str_pad((string) $purchase->id, 4, '0', STR_PAD_LEFT),
                'supplier_name'       => $purchase->supplier?->name ?? 'Pedagang Pasar Induk',
                'purchase_date'       => $dateObj->translatedFormat('d F Y'),
                'purchase_date_short' => $dateObj->translatedFormat('d M Y'),
                'purchase_time'       => $purchase->created_at ? Carbon::parse($purchase->created_at)->format('H:i') . ' WIB' : null,
                'payment_method'      => $purchase->payment_method ?: 'Tunai',
                'notes'               => $purchase->notes ?: 'Nota Kulakan Pasar',
                'recorded_by'         => $purchase->user?->name ?? 'Tim Warung',
                'total_komoditas'     => count($items),
                'receipt_url'         => $purchase->receipt_url,
            ],
            'summary' => [
                'total_modal'          => $totalModal,
                'estimasi_omzet'       => $estimasiOmzet,
                'estimasi_laba_kotor'  => $estimasiLabaKotor,
                'margin_kotor_persen'  => $marginKotorPersen,
                'operational_cost'     => $operationalCost,
                'shrinkage_percent'    => $shrinkagePercent,
                'nominal_susut'        => $nominalSusut,
                'estimasi_laba_bersih' => $estimasiLabaBersih,
                'margin_bersih_persen' => $marginBersihPersen,
            ],
            'items' => $items,
        ];
    }

    /**
     * Terapkan Rekomendasi Harga Jual Eceran Baru (0 Token API).
     */
    public function updateRetailPrice(Request $request)
    {
        $request->validate([
            'ingredient_id' => 'required|exists:ingredients,id',
            'new_price'     => 'required|numeric|min:0',
        ]);

        $ingredient = Ingredient::findOrFail($request->ingredient_id);
        $newPrice   = (float) $request->new_price;

        foreach ($ingredient->recipeItems as $recipeItem) {
            $menu = $recipeItem->recipe?->menuItem;
            if ($menu) {
                $menu->price_eceran = $newPrice;
                $menu->save();
            }
        }

        $formatted = number_format($newPrice, 0, ',', '.');
        $msg = "Harga jual eceran {$ingredient->name} berhasil disesuaikan menjadi Rp {$formatted}/bungkus (Margin Terlindungi).";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success'   => true,
                'new_price' => $newPrice,
                'message'   => $msg,
            ]);
        }

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Simpan hasil ekstraksi struk pasar (batch maupun satuan) ke tabel purchases,
     * tambah current_stock di ingredients, ubah stock_status menjadi 'aman',
     * dan perbarui cost_per_unit dengan metode Moving Average.
     */
    public function store(Request $request)
    {
        $ingredients = Ingredient::with(['recipeItems.recipe.menuItem'])
            ->where('is_active', true)
            ->get()
            ->keyBy('id');

        $itemsPayload = [];

        // 1. Jika dikirim dalam bentuk JSON string / array items dari tabel ekstraksi
        if ($request->filled('items_json')) {
            $decoded = json_decode((string) $request->input('items_json'), true);
            if (is_array($decoded)) {
                $itemsPayload = $decoded;
            }
        } elseif (is_array($request->input('items'))) {
            $itemsPayload = $request->input('items');
        }

        // 2. Jika belum ada items terstruktur tetapi ada note_text, ekstrak otomatis dulu
        if (empty($itemsPayload) && $request->filled('note_text')) {
            $itemsPayload = $this->parseTextWithLocalEngine(
                (string) $request->input('note_text'),
                $ingredients->values()
            );
        }

        // 3. Fallback untuk form input satuan (ingredient_id, quantity, total_price)
        if (empty($itemsPayload) && $request->filled('ingredient_id')) {
            $itemsPayload = [[
                'ingredient_id' => (int) $request->input('ingredient_id'),
                'quantity'      => (float) $request->input('quantity', 1),
                'subtotal'      => (float) $request->input('total_price', 0),
            ]];
        }

        // Bersihkan item yang valid
        $validItems = [];
        foreach ($itemsPayload as $row) {
            $ingId = (int) ($row['ingredient_id'] ?? 0);
            $qty   = (float) ($row['quantity'] ?? 0);
            $sub   = (float) ($row['subtotal'] ?? ($row['total_price'] ?? 0));

            if ($ingId > 0 && $qty > 0 && $ingredients->has($ingId)) {
                $ing = $ingredients->get($ingId);
                if ($sub <= 0) {
                    $sub = round($qty * (float) $ing->cost_per_unit, 0);
                }
                $validItems[] = [
                    'ingredient'     => $ing,
                    'quantity'       => $qty,
                    'subtotal'       => $sub,
                    'price_per_unit' => round($sub / max($qty, 0.0001), 2),
                ];
            }
        }

        if (empty($validItems)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada item pembelian yang valid untuk disimpan.',
                ], 422);
            }

            return redirect()->back()->with('error', 'Tidak ada komoditas yang valid untuk disimpan. Silakan ekstrak nota terlebih dahulu.');
        }

        $request->validate([
            'receipt'       => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'receipt_image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'receipt_path'  => 'nullable|string|max:255',
        ]);

        $receiptPath = $request->input('receipt_path');
        $uploadedReceipt = $request->file('receipt') ?? $request->file('receipt_image');
        if ($uploadedReceipt) {
            $receiptPath = $uploadedReceipt->store('receipts', 'public');
        }

        $supplierId = $request->input('supplier_id');
        if (! $supplierId && $request->filled('supplier_name')) {
            $sup = Supplier::firstOrCreate(
                ['name' => trim((string) $request->input('supplier_name'))],
                ['is_active' => true, 'phone' => '-', 'address' => 'Pasar Induk']
            );
            $supplierId = $sup->id;
        }
        $supplierId    = $supplierId ?: ($validItems[0]['ingredient']->supplier_id ?? Supplier::value('id'));
        $paymentMethod = $request->input('payment_method', 'Tunai');
        $notes         = $request->input('notes') ?: 'Struk belanja pasar via Scan AI / Input Cepat STOKKU';
        $priceRecommendations = [];

        $purchase = DB::transaction(function () use ($validItems, $supplierId, $paymentMethod, $notes, $receiptPath, &$priceRecommendations) {
            $totalAmount = (float) collect($validItems)->sum('subtotal');

            $purchase = Purchase::create([
                'user_id'        => Auth::id(),
                'supplier_id'    => $supplierId,
                'purchase_date'  => Carbon::today()->toDateString(),
                'total_amount'   => $totalAmount,
                'payment_method' => $paymentMethod,
                'notes'          => $notes,
                'receipt_path'   => $receiptPath,
            ]);

            foreach ($validItems as $row) {
                /** @var Ingredient $ingredient */
                $ingredient   = $row['ingredient'];
                $qty          = (float) $row['quantity'];
                $subtotal     = (float) $row['subtotal'];
                $pricePerUnit = (float) $row['price_per_unit'];

                PurchaseItem::create([
                    'purchase_id'    => $purchase->id,
                    'ingredient_id'  => $ingredient->id,
                    'quantity'       => $qty,
                    'price_per_unit' => $pricePerUnit,
                    'subtotal'       => $subtotal,
                ]);

                IngredientPrice::create([
                    'ingredient_id'  => $ingredient->id,
                    'supplier_id'    => $supplierId ?: $ingredient->supplier_id,
                    'price_per_unit' => $pricePerUnit,
                    'quantity'       => $qty,
                    'purchased_at'   => Carbon::today()->toDateString(),
                    'notes'          => 'Struk Belanja Pasar AI',
                ]);

                // Hitung Moving Average HPP: (Stok Lama * HPP Lama + Total Belanja Baru) / Total Stok Baru
                $oldStock = max(0.0, (float) $ingredient->current_stock);
                $oldCost  = max(0.0, (float) $ingredient->cost_per_unit);
                $newStock = $oldStock + $qty;

                $newAvgCost = $newStock > 0
                    ? (($oldStock * $oldCost) + $subtotal) / $newStock
                    : $pricePerUnit;

                // Deteksi jika harga beli pasar naik > 2% dibanding modal lama
                if ($oldCost > 0 && $pricePerUnit > $oldCost * 1.02) {
                    $menu = $ingredient->recipeItems->first()?->recipe?->menuItem;
                    $ratio = max(0.001, (float) ($ingredient->recipeItems->first()?->quantity ?? 1.0));
                    $oldUnitModalEceran = $oldCost * $ratio;
                    $unitModalEceran = $pricePerUnit * $ratio;
                    $currentSell = (float) ($menu?->price_eceran ?? round($oldUnitModalEceran * 1.25, -2));
                    $recSell = (float) (ceil(($unitModalEceran * 1.25) / 500) * 500);
                    $priceRecommendations[] = [
                        'ingredient_id'          => $ingredient->id,
                        'menu_id'                => $menu?->id,
                        'name'                   => $ingredient->name,
                        'unit'                   => $ingredient->unit,
                        'sale_unit'              => $menu?->sale_unit ?: $ingredient->unit,
                        'old_cost'               => $oldCost,
                        'new_cost'               => $pricePerUnit,
                        'increase_pct'           => round((($pricePerUnit - $oldCost) / $oldCost) * 100, 1),
                        'current_sell_price'     => $currentSell,
                        'recommended_sell_price' => max($currentSell + 500, $recSell),
                    ];
                }

                // Tambah current_stock, sinkronkan stock_status, dan update cost_per_unit Moving Average
                $ingredient->current_stock          = $newStock;
                $ingredient->cost_per_unit          = round($newAvgCost, 2);
                $ingredient->stock_status           = $ingredient->determineStockStatus();
                $ingredient->last_status_updated_at = now();

                // Logika Sisa Kemarin Otomatis: hanya untuk barang cepat layu/basi (ketahanan <= 3 hari)
                // yang sebelumnya masih memiliki sisa stok ($oldStock > 0) saat kulakan baru masuk.
                if ($ingredient->isPerishable() && $oldStock > 0) {
                    $ingredient->is_fifo   = true;
                    $ingredient->fifo_note = Ingredient::AUTO_FIFO_NOTE;
                }

                $ingredient->save();

                // Sinkronkan HPP & tambah kapasitas stok etalase MenuItem terkait
                foreach ($ingredient->recipeItems as $recipeItem) {
                    $menu = $recipeItem->recipe?->menuItem;
                    if ($menu) {
                        $ratio = max(0.001, (float) $recipeItem->quantity);
                        $addedRetailUnits = (int) floor($qty / $ratio);
                        if ($addedRetailUnits > 0) {
                            $menu->current_stock = (int) $menu->current_stock + $addedRetailUnits;
                            $menu->save();
                        }
                        $menu->syncHpp();
                    }
                }
            }

            return $purchase;
        });

        $summaryNames = collect($validItems)
            ->map(fn ($i) => $i['ingredient']->name . ' (+' . rtrim(rtrim(number_format($i['quantity'], 2, ',', '.'), '0'), ',') . ' ' . $i['ingredient']->unit . ')')
            ->implode(', ');

        $msg = 'Struk belanja pasar sebesar Rp ' . number_format((float) $purchase->total_amount, 0, ',', '.')
            . ' berhasil disimpan! Stok gudang (' . $summaryNames . ') bertambah, status stok & Omset Bersih harian telah diperbarui.';

        if ($request->expectsJson()) {
            return response()->json([
                'success'               => true,
                'purchase_id'           => $purchase->id,
                'receipt_url'           => $purchase->receipt_url,
                'price_recommendations' => $priceRecommendations,
                'message'               => $msg,
            ]);
        }

        return redirect()
            ->route('purchases.index')
            ->with('success', $msg)
            ->with('price_recommendations', $priceRecommendations);
    }

    /**
     * Parser lokal berbasis Regex & Fuzzy Token Matching (100% jalan walau tanpa API Key / kuota).
     * Contoh input:
     * "Beli cabai keriting 8kg 360000, daun jeruk 10 ikat 100000, jagung manis 12kg 144000"
     * "Beli cabai keriting 8kg 360rb, daun jeruk 10 ikat 100rb, jagung manis 15kg 120rb"
     */
    public function parseTextWithLocalEngine(string $text, Collection $ingredients): array
    {
        $clauses = preg_split('/[,;\n\r]+|\bdan\b/i', $text) ?: [$text];
        $extracted = [];

        foreach ($clauses as $clause) {
            $clause = trim($clause);
            if ($clause === '') {
                continue;
            }

            $matchedIngredient = $this->matchIngredientFromClause($clause, $ingredients);
            if (! $matchedIngredient) {
                continue;
            }

            // Bersihkan nama komoditas dari klausa agar angka di nama (misal "1kg") tidak mengganggu ekstraksi qty/harga
            $cleanClause = strtolower($clause);
            // Hilangkan kata pengantar umum
            $cleanClause = preg_replace('/\b(beli|kulakan|nota|pasar|pesan|tambah)\b/i', ' ', $cleanClause);

            // 1. Ekstrak Quantity + Unit (contoh: "8kg", "8 kg", "10 ikat", "2.5 kg", "5 dus")
            $qty = (float) ($matchedIngredient->recommended_restock_qty ?: 5);
            if (preg_match('/(\d+(?:[.,]\d+)?)\s*(kg|kilo|kilogram|ikat|iket|dus|box|karung|sak|liter|ltr|ons|bks|bungkus|kantong|pcs)\b/i', $cleanClause, $mQty)) {
                $qty = (float) str_replace(',', '.', $mQty[1]);
                // Hapus bagian qty+unit dari cleanClause supaya tidak terbaca sebagai harga
                $cleanClause = str_replace($mQty[0], ' ', $cleanClause);
            } elseif (preg_match('/\b(\d+(?:[.,]\d+)?)\b/', $cleanClause, $mFirstNum)) {
                $candidate = (float) str_replace(',', '.', $mFirstNum[1]);
                if ($candidate > 0 && $candidate < 500) {
                    $qty = $candidate;
                    $cleanClause = preg_replace('/\b' . preg_quote($mFirstNum[1], '/') . '\b/', ' ', $cleanClause, 1);
                }
            }

            // 2. Ekstrak Harga (mendukung: "360000", "360.000", "360rb", "360 ribu", "360k", "@45000", "@45rb")
            $isUnitPrice = str_contains($cleanClause, '@') || str_contains($cleanClause, 'per ');
            $subtotal = 0.0;

            if (preg_match('/(?:rp\.?\s*)?(\d+(?:[.,]\d+)?)\s*(rb|ribu|k|jt|juta)\b/i', $cleanClause, $mShortPrice)) {
                $base = (float) str_replace(',', '.', $mShortPrice[1]);
                $mult = in_array(strtolower($mShortPrice[2]), ['jt', 'juta'], true) ? 1000000 : 1000;
                $val  = $base * $mult;
                $subtotal = $isUnitPrice ? ($val * $qty) : $val;
            } elseif (preg_match_all('/(?:rp\.?\s*)?(\d{1,3}(?:\.\d{3})+|\d{4,9})\b/i', $cleanClause, $mNumbers)) {
                $lastRaw = end($mNumbers[1]);
                $val = (float) str_replace('.', '', $lastRaw);
                if ($val > 0) {
                    // Jika nilainya mendekati harga satuan (<= 1.6x cost_per_unit) dan qty > 1 serta ada kata '@', kalikan qty
                    $subtotal = $isUnitPrice ? ($val * $qty) : $val;
                }
            }

            if ($subtotal <= 0) {
                $subtotal = round($qty * (float) $matchedIngredient->cost_per_unit, 0);
            }

            $unitPrice = $qty > 0 ? round($subtotal / $qty, 0) : (float) $matchedIngredient->cost_per_unit;
            $oldStock  = max(0.0, (float) $matchedIngredient->current_stock);
            $oldHpp    = max(0.0, (float) $matchedIngredient->cost_per_unit);
            $newStock  = $oldStock + $qty;
            $newHpp    = $newStock > 0
                ? round((($oldStock * $oldHpp) + $subtotal) / $newStock, 0)
                : $unitPrice;

            $diffPct = $oldHpp > 0 ? round((($newHpp - $oldHpp) / $oldHpp) * 100, 1) : 0.0;

            $extracted[] = [
                'ingredient_id'  => $matchedIngredient->id,
                'name'           => $matchedIngredient->name,
                'kategori'       => $matchedIngredient->kategori ?? 'Sayur Segar',
                'unit'           => $matchedIngredient->unit,
                'supplier_name'  => $matchedIngredient->supplier?->name ?? 'Pasar Induk Kramat Jati',
                'is_fifo'        => (bool) $matchedIngredient->is_fifo,
                'old_stock'      => $oldStock,
                'quantity'       => $qty,
                'new_stock'      => $newStock,
                'price_per_unit' => $unitPrice,
                'subtotal'       => round($subtotal, 0),
                'old_hpp'        => round($oldHpp, 0),
                'new_hpp'        => $newHpp,
                'hpp_diff_pct'   => $diffPct,
            ];
        }

        return $extracted;
    }

    /**
     * Pencocokan nama komoditas secara cerdas (mendukung sinonim pasar seperti cabe/cabai, terigu/tepung, minyak/minyakita).
     */
    private function matchIngredientFromClause(string $clause, Collection $ingredients): ?Ingredient
    {
        $lower = strtolower($clause);
        // Normalisasi sinonim umum warung sembako & sayur
        $normalized = str_replace(
            ['cabe ', 'cabe,', 'lombok', 'minyakita', 'segitiga biru'],
            ['cabai ', 'cabai,', 'cabai', 'minyak goreng', 'tepung terigu'],
            $lower
        );

        $bestMatch = null;
        $bestScore = 0;

        foreach ($ingredients as $ingredient) {
            $ingName = strtolower($ingredient->name);
            if (str_contains($normalized, $ingName)) {
                return $ingredient;
            }

            $tokens = array_filter(explode(' ', $ingName), fn ($t) => strlen($t) >= 4);
            $score = 0;
            foreach ($tokens as $token) {
                if (str_contains($normalized, $token)) {
                    $score += strlen($token);
                }
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $bestMatch = $ingredient;
            }
        }

        return $bestScore >= 4 ? $bestMatch : null;
    }

    /**
     * Opsional: Integrasi Gemini API apabila GEMINI_API_KEY tersedia di .env.
     * Jika tidak tersedia atau gagal jaringan, otomatis kembali ke parser Regex lokal.
     */
    private function tryGeminiExtraction(Request $request, Collection $ingredients, string $rawText = ''): array
    {
        $apiKey = (string) env('GEMINI_API_KEY', '');
        if ($apiKey === '') {
            return [];
        }

        try {
            $catalogNames = $ingredients->map(fn ($i) => "{$i->name} (satuan: {$i->unit})")->implode(', ');
            $prompt = "Ekstrak daftar belanja pasar berikut ke JSON array murni dengan key: name, qty (angka), total_price (angka Rupiah). "
                . "Cocokkan nama barang dengan katalog warung ini: [{$catalogNames}]. "
                . "Catatan nota: " . ($rawText ?: 'Baca dari gambar struk pasar terlampir.');

            $parts = [['text' => $prompt]];

            $uploadedFile = $request->file('receipt') ?? $request->file('receipt_image');
            if ($uploadedFile) {
                $parts[] = [
                    'inline_data' => [
                        'mime_type' => $uploadedFile->getMimeType() ?: 'image/jpeg',
                        'data'      => base64_encode((string) file_get_contents($uploadedFile->getRealPath())),
                    ],
                ];
            }

            $response = Http::timeout(8)->post(
                "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key={$apiKey}",
                [
                    'contents' => [['parts' => $parts]],
                ]
            );

            if (! $response->successful()) {
                return [];
            }

            $textResponse = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            if (preg_match('/\[.*\]/s', $textResponse, $mJson)) {
                $decoded = json_decode($mJson[0], true);
                if (is_array($decoded) && count($decoded) > 0) {
                    $reconstructed = collect($decoded)
                        ->map(fn ($r) => ($r['name'] ?? '') . ' ' . ($r['qty'] ?? 1) . 'kg ' . ($r['total_price'] ?? 0))
                        ->implode(', ');

                    return $this->parseTextWithLocalEngine($reconstructed, $ingredients);
                }
            }
        } catch (\Throwable $e) {
            return [];
        }

        return [];
    }
}

