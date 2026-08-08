<?php

namespace App\Http\Controllers;

use App\Models\Item;
use App\Models\Category;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $user = request()->user();

        $categoryId = request('category_id');
        $itemId = request('item_id');
        $trendType = request()->has('type')
            ? (in_array(request('type'), ['in', 'out'], true) ? request('type') : null)
            : 'out';
        $period = in_array(request('period'), ['weekly', 'monthly', 'yearly', 'all'], true) ? request('period') : 'weekly';
        $analysisMode = in_array(request('analysis'), ['quantity', 'frequency'], true) ? request('analysis') : 'quantity';
        $recentMovements = StockMovement::with(['item', 'user'])
            ->when($user->isPengguna(), fn ($query) => $query->where('user_id', $user->id))
            ->when($user->isPengelola(), fn ($query) => $query->where('type', 'in'))
            ->when($user->isVerifikator(), fn ($query) => $query->whereNotNull('verification_token'))
            ->latest('movement_date')
            ->latest()
            ->limit(8)
            ->get();
        $restrictedInventory = $user->isPengguna() || $user->isVerifikator();
        $monthExpression = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            ? "DATE_FORMAT(movement_date, '%Y-%m')"
            : "strftime('%Y-%m', movement_date)";
        $yearExpression = in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)
            ? 'YEAR(movement_date)'
            : "strftime('%Y', movement_date)";
        $trendDateFrom = match ($period) {
            'monthly' => now()->subDays(29)->toDateString(),
            'yearly' => now()->subMonths(11)->startOfMonth()->toDateString(),
            'all' => StockMovement::where('status', 'approved')->min('movement_date') ?? now()->toDateString(),
            default => now()->subDays(6)->toDateString(),
        };

        return view('dashboard', [
            'user' => $user,
            'totalItems' => Item::where('is_active', true)->count(),
            'totalStock' => Item::where('is_active', true)->sum('stock'),
            'priorityItemCount' => $restrictedInventory ? 0 : Item::where('is_active', true)->where('is_priority', true)->count(),
            'categories' => $restrictedInventory ? collect() : Category::where('is_active', true)->orderBy('name')->get(),
            'items' => $restrictedInventory ? collect() : Item::where('is_active', true)
                ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
                ->orderBy('name')
                ->get(),
            'selectedCategoryId' => $categoryId,
            'selectedItemId' => $itemId,
            'selectedType' => $trendType,
            'selectedPeriod' => $period,
            'selectedAnalysis' => $analysisMode,
            'trendReportQuery' => array_filter([
                'date_from' => $trendDateFrom,
                'date_to' => now()->toDateString(),
                'trend_group' => in_array($period, ['yearly', 'all'], true) ? ($period === 'all' ? 'yearly' : 'monthly') : 'daily',
                'trend_category_id' => $categoryId,
                'trend_item_id' => $itemId,
            ], fn ($value) => filled($value)),
            'topUsedItems' => $restrictedInventory ? collect() : $this->topItems('out', $categoryId, $itemId, $analysisMode),
            'topIncomingItems' => $user->isAdmin() || $user->isPengelola() ? $this->topItems('in', $categoryId, $itemId, $analysisMode) : collect(),
            'lowestStockItems' => $restrictedInventory ? collect() : Item::with(['category', 'location'])
                ->where('is_active', true)
                ->whereColumn('stock', '<=', 'minimum_stock')
                ->when($categoryId, fn ($query) => $query->where('category_id', $categoryId))
                ->when($itemId, fn ($query) => $query->where('id', $itemId))
                ->orderByDesc('is_priority')
                ->orderBy('stock')
                ->orderBy('name')
                ->limit(6)
                ->get(),
            'lowStockItems' => $restrictedInventory
                ? collect()
                : Item::where('is_active', true)->whereColumn('stock', '<=', 'minimum_stock')->orderBy('stock')->get(),
            'pendingUserCount' => $user->isAdmin() ? User::where('is_active', true)->where('status', 'pending')->count() : 0,
            'pendingMovementCount' => $user->isAdmin() ? StockMovement::where('status', 'pending')->count() : 0,
            'unverifiedMovementCount' => $user->isAdmin() || $user->isVerifikator()
                ? StockMovement::whereNotNull('verification_token')->whereNull('verified_at')->count()
                : 0,
            'myUsageCount' => StockMovement::where('user_id', $user->id)->where('type', 'out')->count(),
            'recentMovements' => $recentMovements,
            'trendSets' => [
                'weekly' => $this->dailyTrend(6, $categoryId, $itemId, $trendType),
                'monthly' => $this->dailyTrend(29, $categoryId, $itemId, $trendType),
                'yearly' => $this->monthlyTrend($monthExpression, 11, $categoryId, $itemId, $trendType),
                'all' => $this->yearlyTrend($yearExpression, $categoryId, $itemId, $trendType),
            ],
        ]);
    }

    private function topItems(string $type, mixed $categoryId, mixed $itemId, string $analysisMode)
    {
        return StockMovement::selectRaw('item_id, SUM(quantity) as total_quantity, COUNT(*) as total_transactions')
            ->with('item.category')
            ->where('type', $type)
            ->where('status', 'approved')
            ->when($itemId, fn ($query) => $query->where('item_id', $itemId))
            ->whereHas('item', function ($query) use ($categoryId) {
                $query->where('is_active', true)
                    ->when($categoryId, fn ($itemQuery) => $itemQuery->where('category_id', $categoryId));
            })
            ->groupBy('item_id')
            ->when(
                $analysisMode === 'frequency',
                fn ($query) => $query->orderByDesc('total_transactions')->orderByDesc('total_quantity'),
                fn ($query) => $query->orderByDesc('total_quantity')->orderByDesc('total_transactions')
            )
            ->limit(6)
            ->get();
    }

    private function dailyTrend(int $daysBack, mixed $categoryId = null, mixed $itemId = null, ?string $type = null)
    {
        $summary = StockMovement::selectRaw('movement_date, type, SUM(quantity) as total')
            ->where('movement_date', '>=', now()->subDays($daysBack)->toDateString())
            ->where('status', 'approved')
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($itemId, fn ($query) => $query->where('item_id', $itemId))
            ->when($categoryId, fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery->where('category_id', $categoryId)))
            ->groupBy('movement_date', 'type')
            ->orderBy('movement_date')
            ->get()
            ->mapWithKeys(fn ($row) => [
                $row->movement_date->toDateString().'|'.$row->type => (int) $row->total,
            ]);

        return collect(range($daysBack, 0))->map(function ($days) use ($summary) {
            $date = now()->subDays($days)->toDateString();

            return [
                'label' => now()->subDays($days)->format('d M'),
                'in' => $summary->get($date.'|in', 0),
                'out' => $summary->get($date.'|out', 0),
            ];
        });
    }

    private function monthlyTrend(string $monthExpression, int $monthsBack, mixed $categoryId = null, mixed $itemId = null, ?string $type = null)
    {
        $summary = StockMovement::selectRaw("{$monthExpression} as period, type, SUM(quantity) as total")
            ->where('status', 'approved')
            ->where('movement_date', '>=', now()->subMonths($monthsBack)->startOfMonth()->toDateString())
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($itemId, fn ($query) => $query->where('item_id', $itemId))
            ->when($categoryId, fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery->where('category_id', $categoryId)))
            ->groupByRaw("{$monthExpression}, type")
            ->orderBy('period')
            ->get();

        return collect(range($monthsBack, 0))->map(function ($months) use ($summary) {
            $period = now()->subMonths($months)->format('Y-m');

            return [
                'label' => now()->subMonths($months)->format('M Y'),
                'in' => (int) $summary->where('period', $period)->where('type', 'in')->sum('total'),
                'out' => (int) $summary->where('period', $period)->where('type', 'out')->sum('total'),
            ];
        });
    }

    private function yearlyTrend(string $yearExpression, mixed $categoryId = null, mixed $itemId = null, ?string $type = null)
    {
        $summary = StockMovement::selectRaw("{$yearExpression} as period, type, SUM(quantity) as total")
            ->where('status', 'approved')
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($itemId, fn ($query) => $query->where('item_id', $itemId))
            ->when($categoryId, fn ($query) => $query->whereHas('item', fn ($itemQuery) => $itemQuery->where('category_id', $categoryId)))
            ->groupByRaw("{$yearExpression}, type")
            ->orderBy('period')
            ->get();

        return $summary->pluck('period')->unique()->values()->map(function ($period) use ($summary) {
            return [
                'label' => (string) $period,
                'in' => (int) $summary->where('period', $period)->where('type', 'in')->sum('total'),
                'out' => (int) $summary->where('period', $period)->where('type', 'out')->sum('total'),
            ];
        })->whenEmpty(fn ($items) => $items->push(['label' => now()->format('Y'), 'in' => 0, 'out' => 0]));
    }
}
