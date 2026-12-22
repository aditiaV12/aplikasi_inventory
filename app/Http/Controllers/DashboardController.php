<?php

namespace App\Http\Controllers;

use App\Enums\ItemDirection;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Partner;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Services\InventorySettings;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(InventorySettings $settings): View
    {
        $now = $settings->now();
        $monthStart = $now->copy()->startOfMonth();
        $monthEnd = $now->copy()->endOfMonth();
        $prevMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $prevMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $totalItems = Product::where('is_active', true)->count();
        $newItemsThisMonth = Product::where('is_active', true)
            ->whereBetween('created_at', [$monthStart, $monthEnd])
            ->count();

        // Hitung pergerakan bersih dari transaksi berstatus posted (mengecualikan reversal)
        $stockInCurrent = $this->sumMovement(ItemDirection::In, $monthStart, $monthEnd);
        $stockInPrev = $this->sumMovement(ItemDirection::In, $prevMonthStart, $prevMonthEnd);

        $stockOutCurrent = $this->sumMovement(ItemDirection::Out, $monthStart, $monthEnd);
        $stockOutPrev = $this->sumMovement(ItemDirection::Out, $prevMonthStart, $prevMonthEnd);

        $activeCategories = Category::where('is_active', true)->count();
        $totalCategories = Category::count();

        $stats = [
            'total_items' => number_format($totalItems, 0, ',', '.'),
            'total_items_meta' => "+{$newItemsThisMonth} item bulan ini",
            'stock_in' => $this->formatNumber($stockInCurrent),
            'stock_in_meta' => $this->formatDeltaMeta($stockInCurrent, $stockInPrev),
            'stock_out' => $this->formatNumber($stockOutCurrent),
            'stock_out_meta' => $this->formatDeltaMeta($stockOutCurrent, $stockOutPrev),
            'categories' => number_format($activeCategories, 0, ',', '.'),
            'categories_meta' => $activeCategories === $totalCategories
                ? 'Semua kategori aktif'
                : "{$activeCategories} dari {$totalCategories} kategori aktif",
        ];

        $recentActivities = StockTransactionItem::query()
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_items.transaction_id')
            ->with(['product:id,name,unit', 'transaction.user:id,name', 'transaction.poster:id,name'])
            ->where('stock_transactions.status', TransactionStatus::Posted->value)
            ->select('stock_transaction_items.*')
            ->orderByDesc('stock_transactions.posted_at')
            ->orderByDesc('stock_transaction_items.id')
            ->limit(5)
            ->get()
            ->map(function (StockTransactionItem $item) use ($now, $settings) {
                $trx = $item->transaction;
                $direction = $item->direction instanceof ItemDirection ? $item->direction->value : $item->direction;
                $type = $trx->type instanceof TransactionType ? $trx->type : TransactionType::from($trx->type);

                $prefix = match ($type) {
                    TransactionType::Opening => 'Stok awal',
                    TransactionType::Adjustment => $direction === 'in' ? 'Penyesuaian masuk' : 'Penyesuaian keluar',
                    TransactionType::Reversal => $direction === 'in' ? 'Reversal masuk' : 'Reversal keluar',
                    default => $direction === 'in' ? 'Stok masuk' : 'Stok keluar',
                };

                $timestamp = ($trx->posted_at ?? $item->created_at)?->timezone($settings->timezone());
                $timeLabel = '-';
                if ($timestamp) {
                    $timeLabel = $timestamp->isSameDay($now)
                        ? $timestamp->format('H:i')
                        : $timestamp->format('d M, H:i');
                }

                return [
                    'type' => $direction,
                    'title' => "{$prefix} ".($item->product?->name ?? 'Produk'),
                    'actor' => $trx->poster?->name ?? $trx->user?->name ?? '-',
                    'reference' => $trx->reference_no ?: $trx->code,
                    'quantity' => $this->toCleanNumeric($item->quantity),
                    'unit' => $item->product?->unit ?? 'unit',
                    'time' => $timeLabel,
                ];
            });

        $lowStockTotal = Product::lowStock()->count();

        $lowStockItems = Product::with('category:id,name')
            ->lowStock()
            ->orderByRaw('(min_stock - stock) DESC')
            ->limit(5)
            ->get()
            ->map(fn (Product $product) => [
                'name' => $product->name,
                'category' => $product->category?->name ?? 'Umum',
                'current_stock' => $this->toCleanNumeric($product->stock),
                'min_stock' => $this->toCleanNumeric($product->min_stock),
                'unit' => $product->unit,
                'href' => Route::has('products.index')
                    ? route('products.index', ['search' => $product->sku])
                    : null,
            ]);

        $latestPostedAt = StockTransaction::where('status', TransactionStatus::Posted->value)
            ->max('posted_at');

        $lastUpdated = ($latestPostedAt
            ? Carbon::parse($latestPostedAt)->timezone($settings->timezone())->format('d M Y, H:i')
            : 'hari ini, '.$now->format('H:i')).' '.$settings->timezoneLabel();

        // Data untuk dropdown di modal Catat Pergerakan
        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'sku', 'name', 'unit', 'stock', 'avg_unit_cost']);

        $partners = Partner::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name', 'type']);

        return view('dashboard.index', compact(
            'stats',
            'recentActivities',
            'lowStockItems',
            'lowStockTotal',
            'now',
            'lastUpdated',
            'products',
            'partners'
        ));
    }

    private function sumMovement(ItemDirection $direction, Carbon $start, Carbon $end): float
    {
        return (float) StockTransactionItem::query()
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_items.transaction_id')
            ->where('stock_transactions.status', TransactionStatus::Posted->value)
            ->where('stock_transactions.type', '!=', TransactionType::Reversal->value)
            ->where('stock_transaction_items.direction', $direction->value)
            ->whereBetween('stock_transactions.transaction_date', [
                $start->toDateString(),
                $end->toDateString(),
            ])
            ->sum('stock_transaction_items.quantity');
    }

    private function formatDeltaMeta(float $current, float $previous): string
    {
        if ($previous <= 0) {
            return $current > 0 ? 'Mulai tercatat bulan ini' : 'Belum ada transaksi bulan ini';
        }

        $percent = (($current - $previous) / $previous) * 100;
        $sign = $percent > 0 ? '+' : '';

        return $sign.number_format($percent, 1, ',', '.').'% dari bulan lalu';
    }

    private function formatNumber(float $value): string
    {
        $decimals = fmod($value, 1.0) === 0.0 ? 0 : 2;

        return number_format($value, $decimals, ',', '.');
    }

    private function toCleanNumeric(float|string|null $value): int|float
    {
        $num = (float) ($value ?? 0);

        return fmod($num, 1.0) === 0.0 ? (int) $num : $num;
    }
}
