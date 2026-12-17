<?php
// app/Http/Controllers/Api/ProductController.php
namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category:id,name')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = "%{$request->search}%";
                $q->where(fn ($sub) => $sub
                    ->where('name', 'ilike', $term)
                    ->orWhere('sku', 'ilike', $term)
                    ->orWhere('barcode', 'ilike', $term));
            })
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')))
            ->when($request->boolean('low_stock'), fn ($q) => $q->whereColumn('stock', '<=', 'min_stock'));

        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'barcode' => ['nullable', 'string', 'max:100', 'unique:products,barcode'],
            'name' => ['required', 'string', 'max:150'],
            'unit' => ['required', 'string', 'max:30'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'target_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Saldo awal sebaiknya diisi lewat transaksi bertipe 'opening' agar jejak audit lengkap
        $validated['stock'] = 0;
        $validated['avg_unit_cost'] = 0;
        $validated['is_active'] ??= true;

        $product = Product::create($validated);

        return response()->json($product->load('category:id,name'), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($product->load('category:id,name'));
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'category_id' => ['sometimes', 'integer', 'exists:categories,id'],
            'sku' => ['sometimes', 'string', 'max:50', "unique:products,sku,{$product->id}"],
            'barcode' => ['nullable', 'string', 'max:100', "unique:products,barcode,{$product->id}"],
            'name' => ['sometimes', 'string', 'max:150'],
            'unit' => ['sometimes', 'string', 'max:30'],
            'rack_location' => ['nullable', 'string', 'max:50'],
            'min_stock' => ['sometimes', 'numeric', 'min:0'],
            'target_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        // Kolom stock & avg_unit_cost sengaja tidak bisa diubah manual di sini
        $product->update($validated);

        return response()->json($product->load('category:id,name'));
    }

    public function destroy(Product $product): JsonResponse
    {
        if ($product->transactionItems()->exists()) {
            return response()->json([
                'message' => 'Produk sudah memiliki riwayat transaksi. Nonaktifkan sebagai gantinya.',
            ], 409);
        }

        $product->delete();

        return response()->json(null, 204);
    }
}
