<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('type', 20);
            $table->string('status', 20)->default('draft');
            $table->date('transaction_date')->default(DB::raw('CURRENT_DATE'));
            $table->string('reference_no', 100)->nullable();
            $table->foreignId('partner_id')
                ->nullable()
                ->constrained('partners')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('reversal_of_id')
                ->nullable()
                ->unique()
                ->constrained('stock_transactions')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->text('attachment_path')->nullable();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->foreignId('posted_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->timestampTz('posted_at')->nullable();
            $table->foreignId('cancelled_by')
                ->nullable()
                ->constrained('users')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
            $table->timestampTz('cancelled_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->text('notes')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->index('partner_id', 'idx_tx_partner');
            $table->index('user_id', 'idx_tx_user');
        });

        DB::statement("
            ALTER TABLE stock_transactions
                ADD CONSTRAINT chk_tx_type CHECK (type IN ('opening', 'in', 'out', 'adjustment', 'reversal')),
                ADD CONSTRAINT chk_tx_status CHECK (status IN ('draft', 'posted', 'cancelled')),
                ADD CONSTRAINT chk_reversal_pair CHECK (
                    (type = 'reversal' AND reversal_of_id IS NOT NULL)
                    OR (type <> 'reversal' AND reversal_of_id IS NULL)
                ),
                ADD CONSTRAINT chk_no_self_reversal CHECK (
                    reversal_of_id IS NULL OR reversal_of_id <> id
                ),
                ADD CONSTRAINT chk_posted_audit CHECK (
                    status <> 'posted' OR (posted_by IS NOT NULL AND posted_at IS NOT NULL)
                ),
                ADD CONSTRAINT chk_cancelled_audit CHECK (
                    status <> 'cancelled' OR (
                        posted_by IS NOT NULL
                        AND posted_at IS NOT NULL
                        AND cancelled_by IS NOT NULL
                        AND cancelled_at IS NOT NULL
                        AND cancel_reason IS NOT NULL
                        AND LENGTH(TRIM(cancel_reason)) > 0
                    )
                ),
                ADD CONSTRAINT chk_adjustment_notes CHECK (
                    type <> 'adjustment' OR (notes IS NOT NULL AND LENGTH(TRIM(notes)) > 0)
                ),
                ADD CONSTRAINT chk_opening_no_partner CHECK (
                    type <> 'opening' OR partner_id IS NULL
                )
        ");

        DB::statement('CREATE INDEX idx_tx_date_status ON stock_transactions (transaction_date DESC, status)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transactions');
    }
};
