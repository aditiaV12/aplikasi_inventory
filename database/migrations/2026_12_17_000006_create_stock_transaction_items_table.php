<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transaction_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')
                ->constrained('stock_transactions')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained('products')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('direction', 10);
            $table->decimal('quantity', 15, 4);
            $table->decimal('qty_change', 15, 4)
                ->storedAs("CASE WHEN direction = 'in' THEN quantity ELSE -quantity END");
            $table->decimal('unit_cost', 15, 2)->default(0);
            $table->decimal('subtotal', 15, 2)
                ->storedAs('ROUND(quantity * unit_cost, 2)');
            $table->decimal('stock_before', 15, 4)->nullable();
            $table->decimal('stock_after', 15, 4)->nullable();
            $table->decimal('avg_cost_after', 15, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->unique(['transaction_id', 'product_id'], 'uq_tx_product');
        });

        DB::statement("
            ALTER TABLE stock_transaction_items
                ADD CONSTRAINT chk_tx_items_direction CHECK (direction IN ('in', 'out')),
                ADD CONSTRAINT chk_tx_items_quantity CHECK (quantity > 0),
                ADD CONSTRAINT chk_tx_items_unit_cost CHECK (unit_cost >= 0),
                ADD CONSTRAINT chk_tx_items_stock_before CHECK (stock_before IS NULL OR stock_before >= 0),
                ADD CONSTRAINT chk_tx_items_stock_after CHECK (stock_after IS NULL OR stock_after >= 0),
                ADD CONSTRAINT chk_tx_items_avg_cost_after CHECK (avg_cost_after IS NULL OR avg_cost_after >= 0),
                ADD CONSTRAINT chk_ledger_math CHECK (
                    (stock_before IS NULL AND stock_after IS NULL AND avg_cost_after IS NULL)
                    OR (
                        stock_before IS NOT NULL
                        AND stock_after IS NOT NULL
                        AND avg_cost_after IS NOT NULL
                        AND stock_before + qty_change = stock_after
                    )
                )
        ");

        DB::statement('CREATE INDEX idx_tx_items_product_tx ON stock_transaction_items (product_id, transaction_id DESC)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transaction_items');
    }
};
