<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\DailySale;
use App\Models\DailySaleItem;
use App\Models\Expense;
use App\Models\Ingredient;
use App\Models\MenuItem;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\SawService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private SawService $sawService)
    {
    }
    public function index(Request $request)
    {
        $period = (string) $request->query('period', 'today');

        $hasCustomInput = $period === 'custom'
            || $request->filled('date')
            || $request->filled('start_date')
            || $request->filled('end_date');

        $validatedDates = [];
        if ($hasCustomInput) {
            $validatedDates = $request->validate([
                'date'       => ['nullable', 'date', 'before_or_equal:today'],
                'start_date' => ['nullable', 'date', 'before_or_equal:today'],
                'end_date'   => ['nullable', 'date', 'before_or_equal:today'],
            ], [
                'date.before_or_equal'       => 'Tanggal tidak boleh melebihi hari ini.',
                'start_date.before_or_equal' => 'Tanggal mulai tidak boleh melebihi hari ini.',
                'end_date.before_or_equal'   => 'Tanggal akhir tidak boleh melebihi hari ini.',
            ]);
        }

        $querySales     = DailySale::query();
        $queryPurchases = Purchase::query();
        $queryExpenses  = Expense::query();

        $dateMode = 'single';

        if ($hasCustomInput && (! empty($validatedDates['date']) || ! empty($validatedDates['start_date']) || ! empty($validatedDates['end_date']))) {
            $period = 'custom';

            if (! empty($validatedDates['date'])) {
                $startDate = Carbon::parse($validatedDates['date'])->startOfDay();
                $endDate   = $startDate->copy()->endOfDay();
                $dateMode  = 'single';
            } else {
                $startDate = Carbon::parse($validatedDates['start_date'] ?? $validatedDates['end_date'])->startOfDay();
                $endDate   = Carbon::parse($validatedDates['end_date'] ?? $validatedDates['start_date'])->endOfDay();

                if ($startDate->gt($endDate)) {
                    [$startDate, $endDate] = [$endDate->copy()->startOfDay(), $startDate->copy()->endOfDay()];
                }
                $dateMode = $startDate->isSameDay($endDate) ? 'single' : 'range';
            }

            if ($startDate->isSameDay($endDate)) {
                $dateStr = $startDate->toDateString();
                $querySales->whereDate('sale_date', $dateStr);
                $queryPurchases->whereDate('purchase_date', $dateStr);
                $queryExpenses->whereDate('expense_date', $dateStr);
                $periodLabel = $startDate->translatedFormat('d M Y');
            } else {
                $startStr = $startDate->toDateString();
                $endStr   = $endDate->toDateString();
                $querySales->whereDate('sale_date', '>=', $startStr)->whereDate('sale_date', '<=', $endStr);
                $queryPurchases->whereDate('purchase_date', '>=', $startStr)->whereDate('purchase_date', '<=', $endStr);
                $queryExpenses->whereDate('expense_date', '>=', $startStr)->whereDate('expense_date', '<=', $endStr);
                $periodLabel = $startDate->year === $endDate->year
                    ? $startDate->translatedFormat('d M') . ' - ' . $endDate->translatedFormat('d M Y')
                    : $startDate->translatedFormat('d M Y') . ' - ' . $endDate->translatedFormat('d M Y');
            }
        } elseif ($period === 'yesterday') {
            $startDate = Carbon::yesterday()->startOfDay();
            $endDate   = $startDate->copy()->endOfDay();
            $dateStr   = $startDate->toDateString();
            $querySales->whereDate('sale_date', $dateStr);
            $queryPurchases->whereDate('purchase_date', $dateStr);
            $queryExpenses->whereDate('expense_date', $dateStr);
            $periodLabel = 'Kemarin';
        } elseif ($period === 'this_week') {
            $startDate = Carbon::now()->subDays(6)->startOfDay();
            $endDate   = Carbon::now()->endOfDay();
            $startStr  = $startDate->toDateString();
            $endStr    = $endDate->toDateString();
            $querySales->whereDate('sale_date', '>=', $startStr)->whereDate('sale_date', '<=', $endStr);
            $queryPurchases->whereDate('purchase_date', '>=', $startStr)->whereDate('purchase_date', '<=', $endStr);
            $queryExpenses->whereDate('expense_date', '>=', $startStr)->whereDate('expense_date', '<=', $endStr);
            $periodLabel = 'Minggu Ini';
            $dateMode    = 'range';
        } elseif ($period === 'this_month') {
            $startDate = Carbon::now()->startOfMonth()->startOfDay();
            $endDate   = Carbon::now()->endOfDay();
            $startStr  = $startDate->toDateString();
            $endStr    = $endDate->toDateString();
            $querySales->whereDate('sale_date', '>=', $startStr)->whereDate('sale_date', '<=', $endStr);
            $queryPurchases->whereDate('purchase_date', '>=', $startStr)->whereDate('purchase_date', '<=', $endStr);
            $queryExpenses->whereDate('expense_date', '>=', $startStr)->whereDate('expense_date', '<=', $endStr);
            $periodLabel = 'Bulan Ini';
            $dateMode    = 'range';
        } else {
            // default: today
            $period    = 'today';
            $startDate = Carbon::today()->startOfDay();
            $endDate   = $startDate->copy()->endOfDay();
            $dateStr   = $startDate->toDateString();
            $querySales->whereDate('sale_date', $dateStr);
            $queryPurchases->whereDate('purchase_date', $dateStr);
            $queryExpenses->whereDate('expense_date', $dateStr);
            $periodLabel = 'Hari Ini';
        }

        $sales          = $querySales->get();
        $totalRev       = (float) $sales->sum('total_revenue');
        $totalHpp       = (float) $sales->sum('total_hpp');
        $grossProfit    = (float) $sales->sum('gross_profit');
        $totalPurchases = (float) (clone $queryPurchases)->sum('total_amount')
            + (float) (clone $queryPurchases)->sum('operational_cost');
        $totalExpenses  = (float) $queryExpenses->sum('amount');

        // Total Belanja Struk Pasar & Pengeluaran = Purchase + Expense pada periode terpilih
        $totalPengeluaran = $totalPurchases + $totalExpenses;

        // Untung (Laba Bersih Warung) = Omzet dikurangi Belanja Struk Pasar & Pengeluaran
        $netProfit = $totalRev - $totalPengeluaran;

        $txCount = DailySaleItem::whereIn('daily_sale_id', $sales->pluck('id'))->count() ?: $sales->count();
        $purchaseCount = (clone $queryPurchases)->count();
        $marginPercent = $totalRev > 0 ? round(($netProfit / $totalRev) * 100, 1) : 0;

        $monthStart = Carbon::now()->startOfMonth();
        $monthEnd   = Carbon::now()->endOfMonth();
        $monthlyRev = (float) DailySale::whereBetween('sale_date', [$monthStart, $monthEnd])->sum('total_revenue');
        $monthlyPur = (float) Purchase::whereBetween('purchase_date', [$monthStart, $monthEnd])
            ->selectRaw('COALESCE(SUM(total_amount + COALESCE(operational_cost, 0)), 0) as total')
            ->value('total');
        $monthlyExp = (float) Expense::whereBetween('expense_date', [$monthStart, $monthEnd])->sum('amount');

        $kpi = [
            'revenue'         => $totalRev,
            'pengeluaran'     => $totalPengeluaran,
            'purchases_total' => $totalPurchases,
            'expenses_total'  => $totalExpenses,
            'profit'          => $netProfit,
            'gross_profit'    => $grossProfit,
            'monthly_revenue' => $monthlyRev,
            'monthly_profit'  => $monthlyRev - ($monthlyPur + $monthlyExp),
            'fc_percent'      => $totalRev > 0 ? round(($totalHpp / $totalRev) * 100, 2) : 0,
            'margin_percent'  => $marginPercent,
            'tx_count'        => $txCount,
            'avg_tx'          => $txCount > 0 ? round($totalRev / $txCount) : 0,
            'purchase_count'  => $purchaseCount,
            'current_period'  => $period,
            'period_label'    => $periodLabel,
            'start_date'      => $startDate->toDateString(),
            'end_date'        => $endDate->toDateString(),
            'date_mode'       => $dateMode,
        ];

        // Ambil seluruh komoditas warung & hitung skor SPK SAW untuk Prioritas Belanja Pagi Ini
        $ingredients = Ingredient::with(['supplier', 'recipeItems.recipe.menuItem'])
            ->where('is_active', true)
            ->get();

        $sawItems = $this->calculateSawPriorities($ingredients);

        $fifoItems = $sawItems->where('is_fifo', true)->values();
        $criticalItems = $sawItems->whereIn('stock_status', [Ingredient::STATUS_HABIS, Ingredient::STATUS_MENIPIS])->values();
        $criticalOrFifoCount = $sawItems->filter(function ($item) {
            return in_array($item->stock_status, [Ingredient::STATUS_HABIS, Ingredient::STATUS_MENIPIS], true)
                || (bool) $item->is_fifo;
        })->count();
        $estimatedModal = $criticalItems->sum('estimated_restock_cost');

        $menus = MenuItem::where('is_active', true)->take(6)->get();
        $suppliers = Supplier::where('is_active', true)->orderBy('name')->get();
        $customers = Customer::orderBy('name')->get();

        return view('dashboard', compact(
            'kpi',
            'sawItems',
            'fifoItems',
            'criticalItems',
            'criticalOrFifoCount',
            'estimatedModal',
            'menus',
            'suppliers',
            'customers'
        ));
    }

    /**
     * Hitung skor Simple Additive Weighting (SAW) terpusat melalui SawService:
     *  - C1 (0.35): Kekritisan Status Stok (Skala 1–3)
     *  - C2 (0.30): Perishability / Cepat Busuk (Skala 1–3)
     *  - C3 (0.20): Indeks Kelarisan Harian (Skala 1–5)
     *  - C4 (0.15): Indeks Margin HPP Moving Average (Skala 1–5)
     *  - Kuantitas belanja menggunakan Order-Up-To: Q_beli = max(0, S_target - S_sisa)
     */
    private function calculateSawPriorities($ingredients)
    {
        if ($ingredients->isEmpty()) {
            return collect();
        }

        $evaluated = $this->sawService->evaluateIngredients($ingredients)['items'];

        return $evaluated->map(function ($row) {
            /** @var Ingredient $ing */
            $ing = $row->ingredient_model;

            $nameLower = strtolower($ing->name);
            if (str_contains($nameLower, 'cabai') || str_contains($nameLower, 'bawang')) {
                $icon = 'nutrition';
            } elseif (str_contains($nameLower, 'daun') || str_contains($nameLower, 'sayur')) {
                $icon = 'eco';
            } elseif (str_contains($nameLower, 'jagung') || str_contains($nameLower, 'tepung') || str_contains($nameLower, 'beras')) {
                $icon = 'grain';
            } elseif (str_contains($nameLower, 'minyak')) {
                $icon = 'water_drop';
            } else {
                $icon = 'inventory_2';
            }

            // Set properti kalkulasi di memori model tanpa mengubah kolom S_target di database
            $ing->setAttribute('target_stock', $row->s_target);
            $ing->setAttribute('q_beli', $row->q_beli);
            $ing->setAttribute('recommended_restock_qty', $row->q_beli);
            $ing->setAttribute('saw_score_raw', $row->saw_score_raw);
            $ing->setAttribute('saw_score', $row->saw_score);
            $ing->setAttribute('saw_percent', (int) round($row->saw_score_raw * 100));
            $ing->setAttribute('saw_rank', $row->saw_rank);
            $ing->setAttribute('rank', $row->rank);
            $ing->setAttribute('peringkat', $row->peringkat);
            $ing->setAttribute('icon_name', $icon);
            $ing->setAttribute('decision_code', $row->decision_code);
            $ing->setAttribute('decision_label', $row->decision_label);
            $ing->setAttribute('urgency_label', $row->decision_label);
            $ing->setAttribute('action_advice', $row->saran_aksi);
            $ing->setAttribute('estimated_restock_cost', $row->estimated_cost);
            $ing->setAttribute('estimated_cost', $row->estimated_cost);
            $ing->setAttribute('linked_menu', $row->linked_menu);
            $ing->setAttribute('price_unset', $row->price_unset);

            return $ing;
        });
    }
}
