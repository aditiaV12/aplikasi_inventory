<?php
// app/Http/Controllers/Api/PartnerController.php
namespace App\Http\Controllers\Api;

use App\Enums\PartnerType;
use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PartnerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Partner::query()
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = "%{$request->search}%";
                $q->where(fn ($sub) => $sub->where('name', 'ilike', $term)->orWhere('code', 'ilike', $term));
            })
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->has('is_active'), fn ($q) => $q->where('is_active', $request->boolean('is_active')));

        return response()->json($query->orderBy('name')->paginate($request->integer('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:partners,code'],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(PartnerType::class)],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['is_active'] ??= true;

        return response()->json(Partner::create($validated), 201);
    }

    public function show(Partner $partner): JsonResponse
    {
        return response()->json($partner);
    }

    public function update(Request $request, Partner $partner): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['sometimes', 'string', 'max:30', "unique:partners,code,{$partner->id}"],
            'name' => ['sometimes', 'string', 'max:150'],
            'type' => ['sometimes', Rule::enum(PartnerType::class)],
            'address' => ['nullable', 'string'],
            'phone' => ['nullable', 'string', 'max:30'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $partner->update($validated);

        return response()->json($partner);
    }

    public function destroy(Partner $partner): JsonResponse
    {
        if ($partner->transactions()->exists()) {
            return response()->json([
                'message' => 'Partner masih direferensikan transaksi. Nonaktifkan sebagai gantinya.',
            ], 409);
        }

        $partner->delete();

        return response()->json(null, 204);
    }
}
