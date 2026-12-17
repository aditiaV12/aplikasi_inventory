<?php
// app/Models/Product.php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'sku',
        'barcode',
        'name',
        'unit',
        'rack_location',
        'stock',
        'min_stock',
        'target_stock',
        'avg_unit_cost',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'stock' => 'decimal:4',
            'min_stock' => 'decimal:4',
            'target_stock' => 'decimal:4',
            'avg_unit_cost' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function transactionItems(): HasMany
    {
        return $this->hasMany(StockTransactionItem::class);
    }
}
