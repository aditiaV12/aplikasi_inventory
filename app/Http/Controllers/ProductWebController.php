<?php

namespace App\Http\Controllers;

use App\Enums\ItemDirection;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockTransaction;
use App\Services\InventorySettings;
use App\Services\StockTransactionService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductWebController extends Controller
{
    public function __construct(private InventorySettings $settings) {}

    public function index(Request $request): View
    {
        $query = $this->filteredQuery($request)
            ->with('category:id,name')
            ->withCount('transactionItems')
            ->orderBy('id');

        $products = $query->paginate(8)->withQueryString();
        $categories = Category::where('is_active', true)->orderBy('name')->get(['id', 'name']);
        // Filter memuat semua kategori: barang lama bisa saja berada di kategori yang sudah nonaktif
        $filterCategories = Category::orderBy('name')->get(['id', 'name', 'is_active']);

        $summary = [
            'total' => Product::count(),
            'low_stock' => Product::lowStock()->count(),
            'categories' => $categories->count(),
        ];

        $latestUpdated = Product::max('updated_at');
        $lastSynced = ($latestUpdated
            ? Carbon::parse($latestUpdated)->timezone($this->settings->timezone())->format('d M Y, H:i')
            : 'hari ini, '.$this->settings->now()->format('H:i')).' '.$this->settings->timezoneLabel();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'filterCategories' => $filterCategories,
            'summary' => $summary,
            'lastSynced' => $lastSynced,
            'settings' => $this->settings,
        ]);
    }

    public function store(Request $request, StockTransactionService $stockService): RedirectResponse
    {
        $validated = Validator::make(
            $request->all(),
            [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
                'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
                'name' => ['required', 'string', 'max:150'],
                'unit' => ['required', 'string', 'max:30'],
                'rack_location' => ['nullable', 'string', 'max:50'],
                'min_stock' => ['required', 'numeric', 'min:0'],
                'target_stock' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['sometimes', 'boolean'],
                'opening_stock' => ['nullable', 'numeric', 'gte:0'],
                'opening_unit_cost' => ['nullable', 'numeric', 'gte:0'],
            ],
            [
                'category_id.required' => 'Pilih kategori barang terlebih dahulu.',
                'sku.unique' => 'SKU sudah digunakan barang lain.',
                'barcode.unique' => 'Barcode sudah digunakan barang lain.',
                'min_stock.required' => 'Stok minimum wajib diisi (boleh 0).',
            ]
        )->validateWithBag('product');

        $openingStock = (float) ($validated['opening_stock'] ?? 0);
        if ($openingStock > 0 && ($validated['opening_unit_cost'] ?? '') === '') {
            throw ValidationException::withMessages([
                'opening_unit_cost' => 'Harga satuan awal wajib diisi jika stok awal lebih dari 0 (isi 0 jika gratis).',
            ])->errorBag('product');
        }

        $product = DB::transaction(function () use ($validated, $openingStock, $request, $stockService) {
            $product = Product::create([
                'category_id' => $validated['category_id'],
                'sku' => trim($validated['sku']),
                'barcode' => filled($validated['barcode'] ?? null) ? trim($validated['barcode']) : null,
                'name' => trim($validated['name']),
                'unit' => trim($validated['unit']),
                'rack_location' => filled($validated['rack_location'] ?? null) ? trim($validated['rack_location']) : null,
                'stock' => 0,
                'min_stock' => $validated['min_stock'],
                'target_stock' => $validated['target_stock'] ?? null,
                'avg_unit_cost' => 0,
                'description' => $validated['description'] ?? null,
                'is_active' => (bool) ($validated['is_active'] ?? true),
            ]);

            // Jika stok awal diisi, catat resmi via transaksi 'opening' agar jejak audit tetap utuh
            if ($openingStock > 0) {
                $openingCost = (float) $validated['opening_unit_cost'];

                $trx = StockTransaction::create([
                    'code' => $stockService->generateCode(TransactionType::Opening),
                    'type' => TransactionType::Opening,
                    'status' => TransactionStatus::Draft,
                    'transaction_date' => $this->settings->now()->toDateString(),
                    'user_id' => $request->user()->id,
                    'notes' => "Stok awal saat registrasi barang {$product->sku}",
                ]);

                $trx->items()->create([
                    'product_id' => $product->id,
                    'direction' => ItemDirection::In,
                    'quantity' => $openingStock,
                    'unit_cost' => $openingCost,
                    'notes' => 'Saldo awal otomatis dari Master Data',
                ]);

                $stockService->post($trx, (int) $request->user()->id);
            }

            return $product;
        });

        $message = $openingStock > 0
            ? "Barang {$product->name} berhasil ditambahkan beserta stok awal."
            : "Barang {$product->name} berhasil ditambahkan.";

        return redirect()->route('products.index')->with('success', $message);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = Validator::make(
            $request->all(),
            [
                'category_id' => ['required', 'integer', 'exists:categories,id'],
                'sku' => ['required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($product->id)],
                'barcode' => ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product->id)],
                'name' => ['required', 'string', 'max:150'],
                'unit' => ['required', 'string', 'max:30'],
                'rack_location' => ['nullable', 'string', 'max:50'],
                'min_stock' => ['required', 'numeric', 'min:0'],
                'target_stock' => ['nullable', 'numeric', 'min:0'],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['sometimes', 'boolean'],
            ],
            [
                'sku.unique' => 'SKU sudah digunakan barang lain.',
                'barcode.unique' => 'Barcode sudah digunakan barang lain.',
            ]
        )->validateWithBag('product');

        // stock & avg_unit_cost sengaja tidak diubah dari form edit master data
        $product->update([
            'category_id' => $validated['category_id'],
            'sku' => trim($validated['sku']),
            'barcode' => filled($validated['barcode'] ?? null) ? trim($validated['barcode']) : null,
            'name' => trim($validated['name']),
            'unit' => trim($validated['unit']),
            'rack_location' => filled($validated['rack_location'] ?? null) ? trim($validated['rack_location']) : null,
            'min_stock' => $validated['min_stock'],
            'target_stock' => $validated['target_stock'] ?? null,
            'description' => $validated['description'] ?? null,
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        return back()->with('success', "Perubahan pada {$product->name} berhasil disimpan.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->transactionItems()->exists()) {
            return back()->with(
                'error',
                "Barang {$product->name} sudah memiliki riwayat transaksi. Nonaktifkan statusnya lewat tombol Edit sebagai gantinya."
            );
        }

        $name = $product->name;
        $product->delete();

        return back()->with('success', "Barang {$name} berhasil dihapus.");
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->filteredQuery($request)
            ->with('category:id,name')
            ->orderBy('id')
            ->get();

        $filename = 'master-data-barang-'.$this->settings->now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            // BOM UTF-8 agar karakter dan kolom terbaca rapi di Excel Windows
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, [
                'ID',
                'SKU',
                'Barcode',
                'Nama Barang',
                'Kategori',
                'Satuan',
                'Lokasi Rak',
                'Harga Rata-rata (IDR)',
                'Stok',
                'Min Stok',
                'Target Stok',
                'Status',
            ]);

            foreach ($rows as $item) {
                $status = ! $item->is_active
                    ? 'Nonaktif'
                    : ((float) $item->stock <= (float) $item->min_stock ? 'Low stock' : 'Tersedia');

                fputcsv($handle, [
                    'ITM-'.str_pad((string) $item->id, 3, '0', STR_PAD_LEFT),
                    $item->sku,
                    $item->barcode ?? '',
                    $item->name,
                    $item->category?->name ?? '-',
                    $item->unit,
                    $item->rack_location ?? '',
                    (float) $item->avg_unit_cost,
                    (float) $item->stock,
                    (float) $item->min_stock,
                    $item->target_stock !== null ? (float) $item->target_stock : '',
                    $status,
                ]);
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filteredQuery(Request $request): Builder
    {
        return Product::query()
            ->when($request->filled('search'), function (Builder $q) use ($request) {
                $raw = trim((string) $request->search);
                $term = $this->likeTerm($raw);

                $q->where(function (Builder $sub) use ($term, $raw) {
                    $sub->where('name', 'ilike', $term)
                        ->orWhere('sku', 'ilike', $term)
                        ->orWhere('barcode', 'ilike', $term);

                    if (preg_match('/^(?:ITM-)?(\d+)$/i', $raw, $matches)) {
                        $sub->orWhere('id', (int) $matches[1]);
                    }
                });
            })
            ->when($request->filled('category_id'), fn (Builder $q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->input('filter') === 'low_stock', fn (Builder $q) => $q->lowStock());
    }
}
