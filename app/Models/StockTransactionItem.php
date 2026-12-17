<?php
// app/Models/StockTransactionItem.php
namespace App\Models;

use App\Enums\ItemDirection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockTransactionItem extends Model
{
    protected $fillable = [
        'transaction_id',
        'product_id',
        'direction',
        'quantity',
        'qty_change',
        'unit_cost',
        'stock_before',
        'stock_after',
        'avg_cost_after',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'direction' => ItemDirection::class,
            'quantity' => 'decimal:4',
            'qty_change' => 'decimal:4',
            'unit_cost' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'stock_before' => 'decimal:4',
            'stock_after' => 'decimal:4',
            'avg_cost_after' => 'decimal:2',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'transaction_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
