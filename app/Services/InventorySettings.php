<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Pengaturan inventaris yang berlaku untuk seluruh workspace.
 * Nilai yang belum pernah disimpan memakai DEFAULTS.
 */
class InventorySettings
{
    public const DEFAULTS = [
        'warehouse_name' => 'Gudang Utama',
        'timezone' => 'Asia/Jakarta',
        'price_decimals' => 0,
        'default_unit' => 'unit',
        'default_min_stock' => 0,
        'notify_low_stock' => true,
        'notify_stock_movement' => true,
    ];

    public const TIMEZONES = [
        'Asia/Jakarta' => 'WIB',
        'Asia/Makassar' => 'WITA',
        'Asia/Jayapura' => 'WIT',
    ];

    /** @var array<string, mixed>|null */
    private ?array $values = null;

    /** @return array<string, mixed> */
    public function all(): array
    {
        return $this->values ??= array_merge(
            self::DEFAULTS,
            Setting::whereIn('key', array_keys(self::DEFAULTS))
                ->get()
                ->mapWithKeys(fn (Setting $setting) => [$setting->key => $setting->value])
                ->all()
        );
    }

    public function get(string $key): mixed
    {
        return $this->all()[$key];
    }

    /** @param array<string, mixed> $values */
    public function update(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach (array_intersect_key($values, self::DEFAULTS) as $key => $value) {
                Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            }
        });

        $this->values = null;
    }

    public function timezone(): string
    {
        return $this->get('timezone');
    }

    public function timezoneLabel(): string
    {
        return self::TIMEZONES[$this->timezone()];
    }

    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }

    public function formatPrice(float|string|null $value): string
    {
        return 'Rp '.number_format((float) $value, (int) $this->get('price_decimals'), ',', '.');
    }
}
