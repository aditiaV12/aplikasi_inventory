<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\InventorySettings;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryWebController extends Controller
{
    public function index(Request $request, InventorySettings $settings): View
    {
        $search = $request->string('search')->trim()->toString();
        $status = $request->string('status')->toString();

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', function ($query) use ($search) {
                $term = $this->likeTerm($search);

                $query->where(function ($q) use ($term) {
                    $q->where('name', 'ilike', $term)
                        ->orWhere('description', 'ilike', $term);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        $totalCategories = Category::count();
        $activeCategories = Category::where('is_active', true)->count();

        $summary = [
            'total' => $totalCategories,
            'active' => $activeCategories,
            'inactive' => max(0, $totalCategories - $activeCategories),
        ];

        $latestUpdatedAt = Category::max('updated_at');
        $lastSynced = ($latestUpdatedAt
            ? Carbon::parse($latestUpdatedAt)->timezone($settings->timezone())->format('d M Y, H:i')
            : 'hari ini, '.$settings->now()->format('H:i')).' '.$settings->timezoneLabel();

        return view('categories.index', compact('categories', 'summary', 'lastSynced'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validateWithBag('category', [
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah terdaftar.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        Category::create([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori \"{$validated['name']}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validateWithBag('category', [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.max' => 'Nama kategori maksimal 100 karakter.',
            'name.unique' => 'Nama kategori sudah digunakan kategori lain.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
        ]);

        $category->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori \"{$category->name}\" berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()
                ->route('categories.index')
                ->with('error', "Kategori \"{$category->name}\" masih digunakan oleh data barang. Nonaktifkan lewat tombol Edit.");
        }

        $name = $category->name;
        $category->delete();

        return redirect()
            ->route('categories.index')
            ->with('success', "Kategori \"{$name}\" berhasil dihapus.");
    }
}
