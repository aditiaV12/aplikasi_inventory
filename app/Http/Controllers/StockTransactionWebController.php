<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Partner;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\StockTransactionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StockTransactionWebController extends Controller
{
    public function __construct(private StockTransactionService $service) {}

    public function store(Request $request): RedirectResponse
    {
        $validator = Validator::make(
            $request->all(),
            [
                'type' => ['required', Rule::enum(TransactionType::class), Rule::notIn([TransactionType::Reversal->value])],
                'action_mode' => ['required', 'in:post,draft'],
                'transaction_date' => ['required', 'date'],
                'reference_no' => ['nullable', 'string', 'max:100'],
                'partner_id' => ['nullable', 'integer', 'exists:partners,id'],
                'idempotency_key' => ['nullable', 'string', 'max:100'],
                'attachment' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
                'notes' => ['nullable', 'string', 'max:1000'],
                'items' => ['required', 'array', 'min:1'],
                'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
                'items.*.direction' => ['nullable', 'in:in,out'],
                'items.*.quantity' => ['required', 'numeric', 'gt:0'],
                'items.*.unit_cost' => ['nullable', 'numeric', 'gte:0'],
                'items.*.notes' => ['nullable', 'string', 'max:500'],
            ],
            [
                'items.required' => 'Minimal harus ada 1 barang dalam transaksi.',
                'items.*.product_id.required' => 'Pilih produk terlebih dahulu.',
                'items.*.quantity.gt' => 'Jumlah barang harus lebih dari 0.',
                'attachment.max' => 'Ukuran lampiran maksimal 2 MB.',
                'attachment.mimes' => 'Lampiran harus berformat JPG, PNG, atau PDF.',
            ]
        );

        $validated = $validator->validateWithBag('movement');

        // Cegah duplikasi jika user klik kirim dua kali atau reload hasil submit
        if (! empty($validated['idempotency_key'])) {
            $existing = StockTransaction::where('idempotency_key', $validated['idempotency_key'])->first();
            if ($existing) {
                return back()->with('success', "Transaksi {$existing->code} sudah tercatat sebelumnya.");
            }
        }

        $type = TransactionType::from($validated['type']);
        $this->validatePartnerCompatibility($type, isset($validated['partner_id']) ? (int) $validated['partner_id'] : null);

        $attachmentPath = null;
        if ($request->hasFile('attachment')) {
            $attachmentPath = $request->file('attachment')->store('attachments', 'public');
        }

        try {
            $trx = DB::transaction(function () use ($validated, $type, $request, $attachmentPath) {
                $header = StockTransaction::create([
                    'code' => $this->service->generateCode($type),
                    'type' => $type,
                    'status' => TransactionStatus::Draft,
                    'transaction_date' => $validated['transaction_date'],
                    'reference_no' => $validated['reference_no'] ?? null,
                    'partner_id' => $validated['partner_id'] ?? null,
                    'user_id' => $request->user()->id,
                    'idempotency_key' => $validated['idempotency_key'] ?? null,
                    'attachment_path' => $attachmentPath,
                    'notes' => $validated['notes'] ?? null,
                ]);

                $productIds = collect($validated['items'])->pluck('product_id')->unique()->all();
                $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

                foreach ($validated['items'] as $index => $itemData) {
                    $direction = $this->service->resolveDirection($type, $itemData['direction'] ?? null);
                    $product = $products->get((int) $itemData['product_id']);

                    // Untuk stok keluar reguler, selalu gunakan avg_unit_cost berjalan produk
                    $unitCost = $type === TransactionType::Out
                        ? (float) $product->avg_unit_cost
                        : (float) ($itemData['unit_cost'] ?? -1);

                    if ($unitCost < 0) {
                        throw ValidationException::withMessages([
                            "items.{$index}.unit_cost" => 'Harga satuan wajib diisi untuk transaksi ini.',
                        ]);
                    }

                    $quantity = (float) $itemData['quantity'];

                    $header->items()->create([
                        'product_id' => $product->id,
                        'direction' => $direction,
                        'quantity' => $quantity,
                        'unit_cost' => $unitCost,
                        'subtotal' => round($quantity * $unitCost, 2),
                        'notes' => $itemData['notes'] ?? null,
                    ]);
                }

                if ($validated['action_mode'] === 'post') {
                    return $this->service->post($header, (int) $request->user()->id);
                }

                return $header;
            });
        } catch (ValidationException $e) {
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }

            // Lempar ulang ke errorBag 'movement' agar modal otomatis terbuka kembali beserta pesan error
            throw ValidationException::withMessages($e->errors())->errorBag('movement');
        } catch (\Throwable $e) {
            if ($attachmentPath) {
                Storage::disk('public')->delete($attachmentPath);
            }

            throw $e;
        }

        $statusText = $validated['action_mode'] === 'post'
            ? 'berhasil dicatat dan stok sudah diperbarui'
            : 'berhasil disimpan sebagai draft';

        return back()->with('success', "Transaksi {$trx->code} {$statusText}.");
    }

    private function validatePartnerCompatibility(TransactionType $type, ?int $partnerId): void
    {
        if (! $partnerId) {
            return;
        }

        $partner = Partner::findOrFail($partnerId);
        $partnerType = $partner->type instanceof PartnerType ? $partner->type : PartnerType::from($partner->type);

        if ($type === TransactionType::In && $partnerType === PartnerType::Recipient) {
            throw ValidationException::withMessages([
                'partner_id' => 'Transaksi masuk hanya boleh memilih partner bertipe supplier atau both.',
            ])->errorBag('movement');
        }

        if ($type === TransactionType::Out && $partnerType === PartnerType::Supplier) {
            throw ValidationException::withMessages([
                'partner_id' => 'Transaksi keluar hanya boleh memilih partner bertipe recipient atau both.',
            ])->errorBag('movement');
        }
    }
}
