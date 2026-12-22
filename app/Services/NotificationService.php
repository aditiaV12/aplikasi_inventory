<?php

namespace App\Services;

use App\Enums\ItemDirection;
use App\Enums\TransactionStatus;
use App\Models\NotificationRead;
use App\Models\Product;
use App\Models\StockTransactionItem;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class NotificationService
{
    private const MOVEMENT_DAYS = 7;

    private const MOVEMENT_LIMIT = 20;

    public function __construct(private InventorySettings $settings) {}

    /**
     * Daftar notifikasi terkini untuk seorang pengguna: stok menipis lebih dulu, lalu pergerakan stok.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function forUser(User $user): Collection
    {
        $notifications = collect();

        if ($this->settings->get('notify_low_stock')) {
            $notifications = $notifications->concat($this->lowStock());
        }

        if ($this->settings->get('notify_stock_movement')) {
            $notifications = $notifications->concat($this->stockMovements());
        }

        $readKeys = NotificationRead::where('user_id', $user->id)
            ->pluck('notification_key')
            ->flip();

        return $notifications
            ->map(fn (array $item) => $item + ['is_read' => $readKeys->has($item['key'])])
            ->values();
    }

    /**
     * Tandai satu notifikasi (berdasarkan key) atau semuanya sebagai sudah dibaca.
     */
    public function markAsRead(User $user, ?string $key = null): void
    {
        $current = $this->forUser($user);

        $rows = $current
            ->where('is_read', false)
            ->when($key !== null, fn (Collection $items) => $items->where('key', $key))
            ->map(fn (array $item) => [
                'user_id' => $user->id,
                'notification_key' => $item['key'],
                'read_at' => now(),
            ])
            ->values()
            ->all();

        // insertOrIgnore: aman jika tombol ditekan dua kali atau dari dua tab sekaligus
        NotificationRead::insertOrIgnore($rows);

        // Bersihkan penanda milik notifikasi yang sudah tidak berlaku
        NotificationRead::where('user_id', $user->id)
            ->whereNotIn('notification_key', $current->pluck('key')->all())
            ->delete();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function lowStock(): Collection
    {
        return Product::lowStock()
            ->orderByRaw('(min_stock - stock) DESC')
            ->orderBy('id')
            ->get(['id', 'sku', 'name', 'unit', 'stock', 'min_stock', 'updated_at'])
            ->toBase()
            ->map(function (Product $product) {
                $isEmpty = (float) $product->stock <= 0;
                $stock = $this->formatQuantity($product->stock);
                $minimum = $this->formatQuantity($product->min_stock);

                return [
                    // Stok ikut dalam key agar perubahan stok berikutnya memunculkan peringatan baru
                    'key' => "low-stock:{$product->id}:{$product->stock}:{$product->min_stock}",
                    'type' => 'low_stock',
                    'title' => $isEmpty ? "Stok {$product->name} habis" : "Stok {$product->name} menipis",
                    'body' => "Tersisa {$stock} dari minimum {$minimum} {$product->unit}. Segera lakukan pengadaan.",
                    'source' => $this->settings->get('warehouse_name'),
                    'time' => $product->updated_at,
                    'href' => route('products.index', ['search' => $product->sku]),
                ];
            });
    }

    /** @return Collection<int, array<string, mixed>> */
    private function stockMovements(): Collection
    {
        return StockTransactionItem::query()
            ->join('stock_transactions', 'stock_transactions.id', '=', 'stock_transaction_items.transaction_id')
            ->with(['product:id,sku,name,unit', 'transaction:id,code,posted_at'])
            ->where('stock_transactions.status', TransactionStatus::Posted->value)
            ->where('stock_transactions.posted_at', '>=', Carbon::now()->subDays(self::MOVEMENT_DAYS))
            ->select('stock_transaction_items.*')
            ->orderByDesc('stock_transactions.posted_at')
            ->orderByDesc('stock_transaction_items.id')
            ->limit(self::MOVEMENT_LIMIT)
            ->get()
            ->toBase()
            ->map(function (StockTransactionItem $item) {
                $isIn = $item->direction === ItemDirection::In;
                $quantity = $this->formatQuantity($item->quantity);
                $verb = $isIn ? 'ditambahkan ke' : 'dikeluarkan dari';

                return [
                    'key' => "movement:{$item->id}",
                    'type' => $isIn ? 'stock_in' : 'stock_out',
                    'title' => $isIn ? 'Barang masuk tercatat' : 'Barang keluar tercatat',
                    'body' => "{$item->transaction->code}: {$quantity} {$item->product->unit} {$item->product->name} telah {$verb} stok.",
                    'source' => 'Stock Movement',
                    'time' => $item->transaction->posted_at,
                    'href' => route('products.index', ['search' => $item->product->sku]),
                ];
            });
    }

    private function formatQuantity(float|string $value): string
    {
        $number = (float) $value;

        return number_format($number, fmod($number, 1.0) === 0.0 ? 0 : 2, ',', '.');
    }
}
