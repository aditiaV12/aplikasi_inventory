<?php

namespace App\Http\Controllers;

use App\Services\InventorySettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function __construct(private InventorySettings $settings) {}

    public function index(Request $request): View
    {
        return view('settings.index', [
            'tab' => $request->query('tab') === 'notifications' ? 'notifications' : 'general',
            'settings' => $this->settings->all(),
            'timezones' => InventorySettings::TIMEZONES,
        ]);
    }

    public function updateGeneral(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_name' => ['required', 'string', 'max:100'],
            'timezone' => ['required', Rule::in(array_keys(InventorySettings::TIMEZONES))],
            'price_decimals' => ['required', 'integer', Rule::in([0, 2])],
            'default_unit' => ['required', 'string', 'max:30'],
            'default_min_stock' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ], [
            'warehouse_name.required' => 'Nama gudang wajib diisi.',
            'warehouse_name.max' => 'Nama gudang maksimal 100 karakter.',
            'timezone.*' => 'Pilih zona waktu yang tersedia.',
            'price_decimals.*' => 'Pilih format mata uang yang tersedia.',
            'default_unit.required' => 'Satuan bawaan wajib diisi.',
            'default_unit.max' => 'Satuan bawaan maksimal 30 karakter.',
            'default_min_stock.required' => 'Stok minimum bawaan wajib diisi (boleh 0).',
            'default_min_stock.*' => 'Stok minimum bawaan harus berupa angka 0 atau lebih.',
        ]);

        $this->settings->update([
            ...$validated,
            'price_decimals' => (int) $validated['price_decimals'],
            'default_min_stock' => (float) $validated['default_min_stock'],
        ]);

        return redirect()
            ->route('settings.index')
            ->with('success', 'Pengaturan inventaris berhasil disimpan.');
    }

    public function updateNotifications(Request $request): RedirectResponse
    {
        $this->settings->update([
            'notify_low_stock' => $request->boolean('notify_low_stock'),
            'notify_stock_movement' => $request->boolean('notify_stock_movement'),
        ]);

        return redirect()
            ->route('settings.index', ['tab' => 'notifications'])
            ->with('success', 'Pengaturan notifikasi berhasil disimpan.');
    }
}
