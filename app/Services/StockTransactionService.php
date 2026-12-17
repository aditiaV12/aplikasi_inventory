<?php
namespace App\Services;

use App\Enums\ItemDirection;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Product;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StockTransactionService
{
    public function generateCode(TransactionType $type): string
    {
        $prefix = match ($type) {
            TransactionType::Opening => 'OPN',
            TransactionType::In => 'IN',
            TransactionType::Out => 'OUT',
            TransactionType::Adjustment => 'ADJ',
            TransactionType::Reversal => 'REV',
        };

        return sprintf('TRX-%s-%s-%s', $prefix, now()->format('Ymd'), strtoupper(Str::random(5)));
    }

    public function resolveDirection(TransactionType $type, ?string $requestedDirection): ItemDirection
    {
        return match ($type) {
            TransactionType::Opening, TransactionType::In => ItemDirection::In,
            TransactionType::Out => ItemDirection::Out,
            TransactionType::Adjustment, TransactionType::Reversal => $requestedDirection
                ? ItemDirection::from($requestedDirection)
                : throw ValidationException::withMessages([
                    'items' => 'Arah item (in/out) wajib diisi untuk transaksi adjustment/reversal.',
                ]),
        };
    }

    public function post(StockTransaction $transaction, int $userId): StockTransaction
    {
        return DB::transaction(function () use ($transaction, $userId) {
            $trx = StockTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status !== TransactionStatus::Draft) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi berstatus draft yang dapat di-post.',
                ]);
            }

            // Urutkan berdasarkan product_id untuk mencegah deadlock di PostgreSQL
            $items = $trx->items()->orderBy('product_id')->orderBy('id')->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'items' => 'Transaksi tidak memiliki item.',
                ]);
            }

            foreach ($items as $item) {
                $product = Product::whereKey($item->product_id)->lockForUpdate()->firstOrFail();

                $stockBefore = (float) $product->stock;
                $currentAvgCost = (float) $product->avg_unit_cost;
                $qty = (float) $item->quantity;

                if ($item->direction === ItemDirection::In) {
                    $unitCost = (float) $item->unit_cost;
                    $qtyChange = $qty;
                    $stockAfter = round($stockBefore + $qty, 4);

                    // Moving Average Cost
                    $avgCostAfter = $stockBefore <= 0
                        ? round($unitCost, 2)
                        : round((($stockBefore * $currentAvgCost) + ($qty * $unitCost)) / $stockAfter, 2);
                } else {
                    if ($stockBefore < $qty) {
                        throw ValidationException::withMessages([
                            'stock' => "Stok produk {$product->sku} tidak cukup. Tersedia: {$stockBefore}, diminta: {$qty}.",
                        ]);
                    }

                    // Untuk 'out' reguler gunakan avg_unit_cost berjalan; untuk 'reversal' gunakan biaya asal
                    $unitCost = $trx->type === TransactionType::Reversal
                        ? (float) $item->unit_cost
                        : $currentAvgCost;

                    $qtyChange = -$qty;
                    $stockAfter = round($stockBefore - $qty, 4);

                    if ($trx->type === TransactionType::Reversal && $stockAfter > 0) {
                        $remainingValue = ($stockBefore * $currentAvgCost) - ($qty * $unitCost);
                        $avgCostAfter = $remainingValue >= 0
                            ? round($remainingValue / $stockAfter, 2)
                            : $currentAvgCost;
                    } else {
                        $avgCostAfter = $currentAvgCost;
                    }
                }

                $subtotal = round($qty * $unitCost, 2);

                $item->update([
                    'qty_change' => $qtyChange,
                    'unit_cost' => $unitCost,
                    'subtotal' => $subtotal,
                    'stock_before' => $stockBefore,
                    'stock_after' => $stockAfter,
                    'avg_cost_after' => $avgCostAfter,
                ]);

                // Simpan per item agar jika produk sama muncul >1x dalam 1 transaksi, saldo tetap berurutan
                $product->update([
                    'stock' => $stockAfter,
                    'avg_unit_cost' => $avgCostAfter,
                ]);
            }

            $trx->update([
                'status' => TransactionStatus::Posted,
                'posted_by' => $userId,
                'posted_at' => now(),
            ]);

            return $trx->load(['items.product', 'partner', 'user', 'poster']);
        });
    }

    public function cancel(StockTransaction $transaction, int $userId, string $reason): StockTransaction
    {
        return DB::transaction(function () use ($transaction, $userId, $reason) {
            $trx = StockTransaction::whereKey($transaction->id)->lockForUpdate()->firstOrFail();

            if ($trx->status === TransactionStatus::Posted) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi yang sudah posted tidak bisa dibatalkan langsung. Gunakan fitur reversal.',
                ]);
            }

            if ($trx->status === TransactionStatus::Cancelled) {
                throw ValidationException::withMessages([
                    'status' => 'Transaksi sudah dibatalkan sebelumnya.',
                ]);
            }

            $trx->update([
                'status' => TransactionStatus::Cancelled,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            return $trx->load(['items.product', 'canceller']);
        });
    }

    public function reverse(StockTransaction $original, int $userId, ?string $notes = null): StockTransaction
    {
        return DB::transaction(function () use ($original, $userId, $notes) {
            $trx = StockTransaction::with('items')->whereKey($original->id)->lockForUpdate()->firstOrFail();

            if ($trx->status !== TransactionStatus::Posted) {
                throw ValidationException::withMessages([
                    'status' => 'Hanya transaksi posted yang dapat di-reversal.',
                ]);
            }

            if ($trx->type === TransactionType::Reversal) {
                throw ValidationException::withMessages([
                    'type' => 'Transaksi reversal tidak dapat di-reversal ulang.',
                ]);
            }

            $alreadyReversed = StockTransaction::where('reversal_of_id', $trx->id)
                ->where('status', TransactionStatus::Posted->value)
                ->exists();

            if ($alreadyReversed) {
                throw ValidationException::withMessages([
                    'reversal_of_id' => 'Transaksi ini sudah pernah di-reversal.',
                ]);
            }

            $reversal = StockTransaction::create([
                'code' => $this->generateCode(TransactionType::Reversal),
                'type' => TransactionType::Reversal,
                'status' => TransactionStatus::Draft,
                'transaction_date' => now()->toDateString(),
                'reference_no' => $trx->code,
                'partner_id' => $trx->partner_id,
                'user_id' => $userId,
                'reversal_of_id' => $trx->id,
                'notes' => $notes ?? "Reversal dari transaksi {$trx->code}",
            ]);

            foreach ($trx->items as $item) {
                $flippedDirection = $item->direction === ItemDirection::In
                    ? ItemDirection::Out
                    : ItemDirection::In;

                $reversal->items()->create([
                    'product_id' => $item->product_id,
                    'direction' => $flippedDirection,
                    'quantity' => $item->quantity,
                    'unit_cost' => $item->unit_cost,
                    'subtotal' => $item->subtotal,
                    'notes' => "Reversal item #{$item->id}",
                ]);
            }

            return $this->post($reversal, $userId);
        });
    }
}
