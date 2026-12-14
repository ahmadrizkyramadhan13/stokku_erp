<?php

namespace App\Http\Controllers;

use App\Models\DailySale;
use App\Models\DailySaleItem;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\WaReportLog;
use App\Services\GeminiService;
use App\Services\SawService;
use App\Services\WaReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpkController extends Controller
{
    public function __construct(private SawService $sawService)
    {
    }
    /**
     * Halaman utama SPK (Metode SAW untuk Prioritas Belanja Pasar & Matriks BCG untuk Evaluasi Portofolio).
     */
    public function index(Request $request)
    {
        $days = (int) $request->input('days', 30);
        if (!in_array($days, [7, 14, 30, 90])) {
            $days = 30;
        }

        $weights = $this->resolveWeights($request);
        $analysis = $this->buildSpkData($days, $weights);
        $latestWaLog = WaReportLog::orderByDesc('report_date')->first();
        $waCard = app(WaReportService::class)->cardData($request->user());

        $tab = $request->input('tab', 'warung');
        $initialTab = in_array($tab, ['warung', 'academic']) ? $tab : 'warung';

        return view('spk.index', array_merge($analysis, [
            'days' => $days,
            'weights' => $weights,
            'latestWaLog' => $latestWaLog,
            'waCard' => $waCard,
            'initialTab' => $initialTab,
        ]));
    }

    /**
     * Unduh laporan PDF Hasil SPK (SAW Prioritas Belanja Pasar + Matriks BCG).
     */
    public function exportPdf(Request $request)
    {
        if (! $request->user()?->isOwner()) {
            return redirect()->route('dashboard')->with('error', 'Akses khusus Owner: Laporan dan estimasi modal hanya dapat diakses oleh Owner.');
        }

        $days = (int) $request->input('days', 30);
        if (!in_array($days, [7, 14, 30, 90])) {
            $days = 30;
        }

        $weights = $this->resolveWeights($request);
        $analysis = $this->buildSpkData($days, $weights);

        $pdf = Pdf::loadView('spk.pdf', array_merge($analysis, [
            'days' => $days,
            'weights' => $weights,
        ]));
        $pdf->setPaper('A4', 'portrait');

        $filename = 'Laporan_SPK_SAW_BCG_STOKKU_' . Carbon::now()->format('Ymd_His') . '.pdf';

        return $pdf->download($filename);
    }

    /**
     * Fitur 2: AI Smart Restock & Asisten Alokasi Modal Belanja (Integrasi SPK SAW).
     */
    public function aiRecommendRestock(Request $request, GeminiService $geminiService)
    {
        abort_unless($request->user()?->isOwner(), 403, 'Hanya Owner yang dapat mengakses rekomendasi alokasi modal belanja AI.');

        $budget = max(50000, (float) $request->input('budget_modal', 750000));
        $days = (int) $request->input('days', 30);
        if (!in_array($days, [7, 14, 30, 90])) {
            $days = 30;
        }

        $weights = $this->resolveWeights($request);
        $spkData = $this->buildSpkData($days, $weights);
        $sawItems = $spkData['sawItems'] ?? collect();

        // Siapkan array data ringkas ranking teratas SAW
        $topItems = $sawItems->take(20)->map(function ($it) {
            return [
                'name'                    => $it->name,
                'stock_status'            => $it->stock_status,
                'current_stock'           => (float) $it->current_stock,
                'minimum_stock'           => (float) $it->minimum_stock,
                'unit'                    => $it->unit,
                'recommended_restock_qty' => (float) $it->recommended_restock_qty,
                'cost_per_unit'           => (float) ($it->cost_per_unit ?? 0),
                'selling_price'           => (float) ($it->price_eceran ?? 0),
                'margin'                  => (float) ($it->c4_raw ?? 0),
                'perishability_score'     => (int) ($it->perishability_score ?? 3),
                'saw_score'               => (float) ($it->saw_score_exact ?? $it->saw_score ?? 0),
                'rank'                    => (int) ($it->rank ?? 1),
            ];
        })->toArray();

        $recommendation = $geminiService->recommendBudgetRestock($budget, $topItems);

        return response()->json([
            'success'        => true,
            'budget'         => $budget,
            'recommendation' => $recommendation,
        ]);
    }

    /**
     * Resolusi bobot kriteria SAW (Default: C1=0.35, C2=0.30, C3=0.20, C4=0.15).
     * Mendukung kustomisasi bobot dinamis melalui query parameter w1, w2, w3, w4.
     * Public agar bisa dipakai ulang oleh WaReportService (laporan WA tutup warung).
     */
    public function resolveWeights(Request $request): array
    {
        return $this->sawService->resolveWeights($request);
    }

    /**
     * Bangun data lengkap SPK Metode SAW & Matriks BCG dengan proteksi penuh Division by Zero.
     * Public agar bisa dipakai ulang oleh WaReportService (Top 5 belanja pasar di laporan WA).
     */
    public function buildSpkData(int $days, array $weights): array
    {
        $startDate = Carbon::now()->subDays($days)->startOfDay();

        $startDateStr = $startDate->toDateString();

        // 1. Ambil agregasi penjualan per MenuItem pada periode terpilih berdasarkan sale_date
        $salesData = DailySaleItem::join('daily_sales', 'daily_sales.id', '=', 'daily_sale_items.daily_sale_id')
            ->select(
                'daily_sale_items.menu_item_id',
                DB::raw('SUM(daily_sale_items.qty_sold) as total_qty'),
                DB::raw('SUM(daily_sale_items.subtotal_revenue) as total_revenue'),
                DB::raw('SUM(daily_sale_items.subtotal_hpp) as total_hpp'),
                DB::raw('COUNT(DISTINCT daily_sale_items.daily_sale_id) as tx_count'),
                DB::raw('COUNT(DISTINCT DATE(daily_sales.sale_date)) as active_days')
            )
            ->whereDate('daily_sales.sale_date', '>=', $startDateStr)
            ->groupBy('daily_sale_items.menu_item_id')
            ->get()
            ->keyBy('menu_item_id');

        $totalActiveDaysAll = (int) DailySale::whereDate('sale_date', '>=', $startDateStr)
            ->selectRaw('COUNT(DISTINCT DATE(sale_date)) as cnt')
            ->value('cnt');

        $datasetConfidence = min(98, max(35, (int) round(($totalActiveDaysAll / max($days, 1)) * 100)));

        // 2. Matriks BCG untuk SELURUH MenuItem (termasuk barang baru yang belum punya histori penjualan)
        $allMenus = MenuItem::with('recipe.items.ingredient')->get();

        $total_sold_all = (float) $salesData->sum('total_qty');
        $total_cm_all = 0.0;

        foreach ($allMenus as $menu) {
            $sale = $salesData->get($menu->id);
            $qty = $sale ? (float) $sale->total_qty : 0.0;
            $rev = $sale ? (float) $sale->total_revenue : 0.0;
            $hpp = $sale ? (float) $sale->total_hpp : 0.0;
            $txCount = $sale ? (int) $sale->tx_count : 0;
            $activeDays = $sale ? (int) $sale->active_days : 0;

            $menu->sold_qty = $qty;
            $menu->revenue = $rev;
            $menu->total_cost = $hpp;
            $menu->tx_count = $txCount;
            $menu->active_days = $activeDays;
            $menu->is_new_item = ($qty <= 0);

            // Margin Kontribusi per unit: gunakan realisasi penjualan jika ada, atau estimasi harga jual - HPP untuk barang baru (Aman dari Division by Zero)
            $theoreticalMargin = max(0.0, (float) $menu->price_eceran - (float) $menu->hpp);
            $menu->cm_per_item = $qty > 0
                ? (($rev - $hpp) / max($qty, 1))
                : $theoreticalMargin;

            $menu->total_cm = $qty > 0 ? ($rev - $hpp) : 0.0;
            $total_cm_all += $menu->total_cm;

            // Pangsa pasar / Menu Mix (%) dengan proteksi Division by Zero
            $menu->mm_percent = $total_sold_all > 0
                ? (($qty / max($total_sold_all, 1)) * 100)
                : 0.0;

            // Confidence Score per item (0-100%)
            if ($qty <= 0) {
                $menu->confidence_score = 25;
                $menu->confidence_label = 'Barang Baru (Estimasi Margin)';
            } else {
                $dayFactor = min(1.0, $activeDays / max(min($days, 14), 1));
                $txFactor = min(1.0, $txCount / 10);
                $menu->confidence_score = (int) round(45 + ($dayFactor * 35) + ($txFactor * 18));
                $menu->confidence_label = $menu->confidence_score >= 80
                    ? 'Tinggi (Data Historis Kuat)'
                    : 'Sedang (Data Transaksi Cukup)';
            }
        }

        $menuCount = max($allMenus->count(), 1);
        $avg_mm = $total_sold_all > 0 ? ((1 / $menuCount) * 0.7 * 100) : 0.0;
        $avg_cm = $total_sold_all > 0
            ? ($total_cm_all / max($total_sold_all, 1))
            : (float) ($allMenus->avg('cm_per_item') ?? 0.0);

        $bcgByIngredientId = [];

        foreach ($allMenus as $menu) {
            $isHighMM = ($total_sold_all > 0) && ($menu->mm_percent >= $avg_mm);
            $isHighCM = $menu->cm_per_item >= $avg_cm;

            if ($isHighMM && $isHighCM) {
                $menu->category = 'Star';
                $menu->category_label = 'Unggulan Warung (Star)';
                $menu->action = 'Komoditas primadona warung (Laris & Margin Tinggi). Jaga ketersediaan stok harian dan prioritaskan di etalase depan.';
            } elseif ($isHighMM && !$isHighCM) {
                $menu->category = 'Plowhorse';
                $menu->category_label = 'Penarik Pembeli (Plowhorse)';
                $menu->action = 'Sangat laris dicari pelanggan namun margin tipis. Pertahankan stok sebagai penarik trafik belanja & bundel dengan bumbu margin tinggi.';
            } elseif (!$isHighMM && $isHighCM) {
                $menu->category = 'Puzzle';
                $menu->category_label = 'Potensial / Margin Tinggi (Puzzle)';
                $menu->action = $menu->is_new_item
                    ? 'Komoditas baru dengan potensi margin tinggi. Tawarkan aktif ke pelanggan warung untuk mulai membangun histori penjualan.'
                    : 'Keuntungan per unit tinggi namun perputaran masih lambat. Beli secukupnya di pasar dan tawarkan paket hemat ke pelanggan.';
            } else {
                $menu->category = 'Dog';
                $menu->category_label = 'Evaluasi Stok (Dog)';
                $menu->action = $menu->is_new_item
                    ? 'Komoditas baru dengan margin standar dan belum ada transaksi. Pantau penjualan minggu pertama sebelum menambah stok gudang.'
                    : 'Perputaran lambat dan margin tipis. Kurangi jumlah kulakan pasar agar modal tidak mengendap atau membusuk di gudang.';
            }

            if ($menu->recipe && $menu->recipe->items) {
                foreach ($menu->recipe->items as $recipeItem) {
                    if ($recipeItem->ingredient_id) {
                        $bcgByIngredientId[$recipeItem->ingredient_id] = [
                            'category' => $menu->category,
                            'category_label' => $menu->category_label,
                            'menu_name' => $menu->name,
                            'sale_unit' => $menu->sale_unit ?: 'unit',
                            'ratio' => max(0.001, (float) $recipeItem->quantity),
                            'price_eceran' => (float) $menu->price_eceran,
                            'hpp' => (float) $menu->hpp,
                            'sold_qty' => (float) $menu->sold_qty,
                            'cm_per_item' => (float) $menu->cm_per_item,
                            'confidence_score' => (int) $menu->confidence_score,
                        ];
                    }
                }
            }
        }

        $menus = $allMenus->sortByDesc(function ($menu) {
            $order = ['Star' => 4, 'Plowhorse' => 3, 'Puzzle' => 2, 'Dog' => 1];
            return ($order[$menu->category] ?? 0) * 100000 + $menu->sold_qty;
        })->values();

        // 3. Perhitungan Metode SAW (Simple Additive Weighting), Guardrail FIFO, & Order-Up-To via SawService
        $ingredients = Ingredient::where('is_active', true)->get();

        $sawResult = $this->sawService->evaluateIngredients($ingredients, $bcgByIngredientId, $weights, $days);
        $sawItems  = $sawResult['items'];
        $maxValues = $sawResult['max_values'];

        $urgentItems = $sawItems->filter(fn ($i) => in_array($i->decision_code, ['WAJIB_BELI_SEGERA', 'PRIORITAS_TINGGI'], true));
        if ($urgentItems->isEmpty()) {
            $urgentItems = $sawItems->filter(fn ($i) => in_array($i->stock_status, ['habis', 'menipis'], true));
        }

        $sawSummary = [
            'urgent_count'         => $urgentItems->count(),
            'total_estimated_cost' => $urgentItems->sum('estimated_cost'),
            'all_estimated_cost'   => $sawItems->sum('estimated_cost'),
            'top_item'             => $sawItems->first(),
            'max_values'           => $maxValues,
        ];

        return [
            'sawItems' => $sawItems,
            'sawSummary' => $sawSummary,
            'menus' => $menus,
            'avg_mm' => $avg_mm,
            'avg_cm' => $avg_cm,
            'total_sold_all' => $total_sold_all,
            'total_cm_all' => $total_cm_all,
            'datasetConfidence' => $datasetConfidence,
        ];
    }
}
