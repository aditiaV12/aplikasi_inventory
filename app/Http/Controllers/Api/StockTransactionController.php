<?php
// app/Http/Controllers/Api/StockTransactionController.php
namespace App\Http\Controllers\Api;

use App\Enums\PartnerType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use App\Models\StockTransaction;
use App\Services\StockTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockTransactionController extends Controller
{
    public function __construct(private StockTransactionService $service) {}

    public function index(Request $request): JsonResponse
    {
        $query = StockTransaction::with(['partner:id,code,name,type', 'user:id,name', 'poster:id,name'])
            ->withCount('items')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('partner_id'), fn ($q) => $q->where('partner_id', $request->integer('partner_id')))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('transaction_date', '>=', $request->date_from))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('transaction_date', '<=', $request->date_to))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = "%{$request->search}%";
                $q->where(fn ($sub) => $sub->where('code', 'ilike', $term)->orWhere('reference_no', 'ilike', $term));
            });

        return response()->json(
            $query->orderByDesc('transaction_date')->orderByDesc('id')->paginate($request->integer('per_page', 15))
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['required', Rule::enum(TransactionType::class), Rule::notIn([TransactionType::Reversal->value])],
            'transaction_date' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.direction' => ['nullable', 'in:in,out'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required', 'numeric', 'gte:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        // Cek idempotency key agar klik ganda tidak membuat transaksi duplikat
        if (!empty($validated['idempotency_key'])) {
            $existing = StockTransaction::with('items.product')
                ->where('idempotency_key', $validated['idempotency_key'])
                ->first();

            if ($existing) {
                return response()->json($existing, 200);
            }
        }

        $type = TransactionType::from($validated['type']);
        $this->validatePartnerCompatibility($type, $validated['partner_id'] ?? null);

        $trx = DB::transaction(function () use ($validated, $type, $request) {
            $header = StockTransaction::create([
                'code' => $this->service->generateCode($type),
                'type' => $type,
                'status' => TransactionStatus::Draft,
                'transaction_date' => $validated['transaction_date'],
                'reference_no' => $validated['reference_no'] ?? null,
                'partner_id' => $validated['partner_id'] ?? null,
                'user_id' => $request->user()->id,
                'idempotency_key' => $validated['idempotency_key'] ?? null,
                'attachment_path' => $validated['attachment_path'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $itemData) {
                $direction = $this->service->resolveDirection($type, $itemData['direction'] ?? null);

                $header->items()->create([
                    'product_id' => $itemData['product_id'],
                    'direction' => $direction,
                    'quantity' => $itemData['quantity'],
                    'unit_cost' => $itemData['unit_cost'],
                    'subtotal' => round((float) $itemData['quantity'] * (float) $itemData['unit_cost'], 2),
                    'notes' => $itemData['notes'] ?? null,
                ]);
            }

            return $header->load(['items.product:id,sku,name,unit', 'partner:id,code,name']);
        });

        return response()->json($trx, 201);
    }

    public function show(StockTransaction $stockTransaction): JsonResponse
    {
        return response()->json($stockTransaction->load([
            'items.product:id,sku,name,unit,stock,avg_unit_cost',
            'partner:id,code,name,type',
            'user:id,name',
            'poster:id,name',
            'canceller:id,name',
            'reversalOf:id,code',
            'reversals:id,code,status,reversal_of_id',
        ]));
    }

    public function update(Request $request, StockTransaction $stockTransaction): JsonResponse
    {
        if ($stockTransaction->status !== TransactionStatus::Draft) {
            return response()->json([
                'message' => 'Hanya transaksi berstatus draft yang dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'transaction_date' => ['sometimes', 'date'],
            'reference_no' => ['nullable', 'string', 'max:100'],
            'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
            'attachment_path' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.product_id' => ['required_with:items', 'integer', 'exists:products,id'],
            'items.*.direction' => ['nullable', 'in:in,out'],
            'items.*.quantity' => ['required_with:items', 'numeric', 'gt:0'],
            'items.*.unit_cost' => ['required_with:items', 'numeric', 'gte:0'],
            'items.*.notes' => ['nullable', 'string'],
        ]);

        if (array_key_exists('partner_id', $validated)) {
            $this->validatePartnerCompatibility($stockTransaction->type, $validated['partner_id']);
        }

        $updated = DB::transaction(function () use ($stockTransaction, $validated) {
            $headerFields = collect($validated)->except('items')->toArray();
            $stockTransaction->update($headerFields);

            if (array_key_exists('items', $validated)) {
                $stockTransaction->items()->delete();

                foreach ($validated['items'] as $itemData) {
                    $direction = $this->service->resolveDirection(
                        $stockTransaction->type,
                        $itemData['direction'] ?? null
                    );

                    $stockTransaction->items()->create([
                        'product_id' => $itemData['product_id'],
                        'direction' => $direction,
                        'quantity' => $itemData['quantity'],
                        'unit_cost' => $itemData['unit_cost'],
                        'subtotal' => round((float) $itemData['quantity'] * (float) $itemData['unit_cost'], 2),
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }
            }

            return $stockTransaction->load(['items.product:id,sku,name,unit', 'partner:id,code,name']);
        });

        return response()->json($updated);
    }

    public function destroy(StockTransaction $stockTransaction): JsonResponse
    {
        if ($stockTransaction->status !== TransactionStatus::Draft) {
            return response()->json([
                'message' => 'Hanya transaksi berstatus draft yang dapat dihapus.',
            ], 422);
        }

        DB::transaction(function () use ($stockTransaction) {
            $stockTransaction->items()->delete();
            $stockTransaction->delete();
        });

        return response()->json(null, 204);
    }

    public function post(Request $request, StockTransaction $stockTransaction): JsonResponse
    {
        $posted = $this->service->post($stockTransaction, $request->user()->id);

        return response()->json($posted);
    }

    public function cancel(Request $request, StockTransaction $stockTransaction): JsonResponse
    {
        $validated = $request->validate([
            'cancel_reason' => ['required', 'string', 'max:500'],
        ]);

        $cancelled = $this->service->cancel(
            $stockTransaction,
            $request->user()->id,
            $validated['cancel_reason']
        );

        return response()->json($cancelled);
    }

    public function reverse(Request $request, StockTransaction $stockTransaction): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $reversal = $this->service->reverse(
            $stockTransaction,
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return response()->json($reversal, 201);
    }

    private function validatePartnerCompatibility(TransactionType $type, ?int $partnerId): void
    {
        if (!$partnerId) {
            return;
        }

        $partner = Partner::findOrFail($partnerId);

        if ($type === TransactionType::In && $partner->type === PartnerType::Recipient) {
            throw ValidationException::withMessages([
                'partner_id' => 'Transaksi masuk hanya boleh menggunakan partner bertipe supplier atau both.',
            ]);
        }

        if ($type === TransactionType::Out && $partner->type === PartnerType::Supplier) {
            throw ValidationException::withMessages([
                'partner_id' => 'Transaksi keluar hanya boleh menggunakan partner bertipe recipient atau both.',
            ]);
        }
    }
}
