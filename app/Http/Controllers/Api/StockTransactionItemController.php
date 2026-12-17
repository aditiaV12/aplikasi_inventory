<?php
// app/Http/Controllers/Api/StockTransactionItemController.php
namespace App\Http\Controllers\Api;

use App\Enums\TransactionStatus;
use App\Http\Controllers\Controller;
use App\Models\StockTransaction;
use App\Models\StockTransactionItem;
use App\Services\StockTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StockTransactionItemController extends Controller
{
    public function __construct(private StockTransactionService $service) {}

    public function index(StockTransaction $stockTransaction): JsonResponse
    {
        return response()->json($stockTransaction->items()->with('product:id,sku,name,unit')->get());
    }

    public function store(Request $request, StockTransaction $stockTransaction): JsonResponse
    {
        if ($stockTransaction->status !== TransactionStatus::Draft) {
            return response()->json(['message' => 'Item hanya bisa ditambah pada transaksi draft.'], 422);
        }

        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'direction' => ['nullable', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['required', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $direction = $this->service->resolveDirection($stockTransaction->type, $validated['direction'] ?? null);

        $item = $stockTransaction->items()->create([
            'product_id' => $validated['product_id'],
            'direction' => $direction,
            'quantity' => $validated['quantity'],
            'unit_cost' => $validated['unit_cost'],
            'subtotal' => round((float) $validated['quantity'] * (float) $validated['unit_cost'], 2),
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json($item->load('product:id,sku,name,unit'), 201);
    }

    public function update(Request $request, StockTransaction $stockTransaction, StockTransactionItem $item): JsonResponse
    {
        abort_if($item->transaction_id !== $stockTransaction->id, 404);

        if ($stockTransaction->status !== TransactionStatus::Draft) {
            return response()->json(['message' => 'Item hanya bisa diubah pada transaksi draft.'], 422);
        }

        $validated = $request->validate([
            'product_id' => ['sometimes', 'integer', 'exists:products,id'],
            'direction' => ['sometimes', 'in:in,out'],
            'quantity' => ['sometimes', 'numeric', 'gt:0'],
            'unit_cost' => ['sometimes', 'numeric', 'gte:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $quantity = (float) ($validated['quantity'] ?? $item->quantity);
        $unitCost = (float) ($validated['unit_cost'] ?? $item->unit_cost);
        $validated['subtotal'] = round($quantity * $unitCost, 2);

        if (isset($validated['direction'])) {
            $validated['direction'] = $this->service->resolveDirection($stockTransaction->type, $validated['direction']);
        }

        $item->update($validated);

        return response()->json($item->load('product:id,sku,name,unit'));
    }

    public function destroy(StockTransaction $stockTransaction, StockTransactionItem $item): JsonResponse
    {
        abort_if($item->transaction_id !== $stockTransaction->id, 404);

        if ($stockTransaction->status !== TransactionStatus::Draft) {
            return response()->json(['message' => 'Item hanya bisa dihapus pada transaksi draft.'], 422);
        }

        $item->delete();

        return response()->json(null, 204);
    }
}
