<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Isi notifikasi dihitung langsung dari data stok; tabel ini hanya menyimpan status "sudah dibaca"
        Schema::create('notification_reads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('notification_key', 150);
            $table->timestampTz('read_at')->useCurrent();

            $table->unique(['user_id', 'notification_key'], 'uq_notification_reads_user_key');
        });

        DB::statement('ALTER TABLE notification_reads ENABLE ROW LEVEL SECURITY');
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_reads');
    }
};
