<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')
                ->constrained('categories')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('sku', 50)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->string('name', 150);
            $table->string('unit', 30);
            $table->string('rack_location', 50)->nullable();
            $table->decimal('stock', 15, 4)->default(0);
            $table->decimal('min_stock', 15, 4)->default(0);
            $table->decimal('target_stock', 15, 4)->nullable();
            $table->decimal('avg_unit_cost', 15, 2)->default(0);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->index('category_id', 'idx_products_category');
        });

        DB::statement("
            ALTER TABLE products
                ADD CONSTRAINT chk_products_stock CHECK (stock >= 0),
                ADD CONSTRAINT chk_products_min_stock CHECK (min_stock >= 0),
                ADD CONSTRAINT chk_products_target_stock CHECK (target_stock IS NULL OR target_stock >= 0),
                ADD CONSTRAINT chk_products_avg_unit_cost CHECK (avg_unit_cost >= 0),
                ADD CONSTRAINT chk_target_gte_min CHECK (target_stock IS NULL OR target_stock >= min_stock)
        ");

        DB::statement('CREATE INDEX idx_products_low_stock ON products (stock, min_stock) WHERE is_active = TRUE');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
