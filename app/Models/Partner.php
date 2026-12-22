<?php

// app/Models/Partner.php

namespace App\Models;

use App\Enums\PartnerType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partner extends Model
{
    protected $fillable = ['code', 'name', 'type', 'address', 'phone', 'is_active'];

    protected function casts(): array
    {
        return [
            'type' => PartnerType::class,
            'is_active' => 'boolean',
        ];
    }

    /** Mitra bertipe "both" termasuk supplier sekaligus pelanggan. */
    public function scopeSuppliers(Builder $query): void
    {
        $query->whereIn('type', [PartnerType::Supplier->value, PartnerType::Both->value]);
    }

    public function scopeRecipients(Builder $query): void
    {
        $query->whereIn('type', [PartnerType::Recipient->value, PartnerType::Both->value]);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(StockTransaction::class);
    }
}
