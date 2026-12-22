<?php

namespace App\Http\Controllers;

use App\Enums\PartnerType;
use App\Models\Partner;
use App\Services\InventorySettings;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PartnerWebController extends Controller
{
    public function index(Request $request, InventorySettings $settings): View
    {
        $search = $request->string('search')->trim()->toString();
        $type = $request->string('type')->toString();
        $status = $request->string('status')->toString();

        $partners = Partner::query()
            ->withCount('transactions')
            ->when($search !== '', function ($query) use ($search) {
                $term = $this->likeTerm($search);

                $query->where(fn ($q) => $q
                    ->where('name', 'ilike', $term)
                    ->orWhere('code', 'ilike', $term)
                    ->orWhere('phone', 'ilike', $term)
                    ->orWhere('address', 'ilike', $term));
            })
            ->when($type === 'supplier', fn ($query) => $query->suppliers())
            ->when($type === 'recipient', fn ($query) => $query->recipients())
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(10)
            ->withQueryString();

        $summary = [
            'total' => Partner::count(),
            'supplier' => Partner::suppliers()->count(),
            'recipient' => Partner::recipients()->count(),
            'inactive' => Partner::where('is_active', false)->count(),
        ];

        $latestUpdatedAt = Partner::max('updated_at');
        $lastSynced = ($latestUpdatedAt
            ? Carbon::parse($latestUpdatedAt)->timezone($settings->timezone())->format('d M Y, H:i')
            : 'hari ini, '.$settings->now()->format('H:i')).' '.$settings->timezoneLabel();

        return view('partners.index', compact('partners', 'summary', 'lastSynced'));
    }

    public function store(Request $request): RedirectResponse
    {
        $partner = Partner::create($this->validated($request));

        return redirect()
            ->route('partners.index')
            ->with('success', "Mitra \"{$partner->name}\" berhasil ditambahkan.");
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $partner->update($this->validated($request, $partner));

        return back()->with('success', "Mitra \"{$partner->name}\" berhasil diperbarui.");
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        if ($partner->transactions()->exists()) {
            return back()->with(
                'error',
                "Mitra \"{$partner->name}\" sudah memiliki riwayat transaksi. Nonaktifkan lewat tombol Edit."
            );
        }

        $name = $partner->name;
        $partner->delete();

        return back()->with('success', "Mitra \"{$name}\" berhasil dihapus.");
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Partner $partner = null): array
    {
        $validated = $request->validateWithBag('partner', [
            'code' => ['required', 'string', 'max:30', Rule::unique('partners', 'code')->ignore($partner?->id)],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(PartnerType::class)],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\-\s.]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.required' => 'Kode mitra wajib diisi.',
            'code.max' => 'Kode mitra maksimal 30 karakter.',
            'code.unique' => 'Kode mitra sudah digunakan mitra lain.',
            'name.required' => 'Nama mitra wajib diisi.',
            'name.max' => 'Nama mitra maksimal 150 karakter.',
            'type.*' => 'Pilih jenis mitra yang tersedia.',
            'phone.max' => 'Nomor telepon maksimal 30 karakter.',
            'phone.regex' => 'Nomor telepon hanya boleh berisi angka, spasi, dan tanda + - ( ) .',
            'address.max' => 'Alamat maksimal 500 karakter.',
        ]);

        return [
            'code' => $validated['code'],
            'name' => $validated['name'],
            'type' => $validated['type'],
            'phone' => $validated['phone'] ?? null,
            'address' => $validated['address'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
