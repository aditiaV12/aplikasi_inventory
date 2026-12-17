<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE FUNCTION fn_set_updated_at()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    NEW.updated_at := NOW();
    RETURN NEW;
END;
$$;

CREATE OR REPLACE FUNCTION fn_guard_stock_transactions()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
BEGIN
    IF TG_OP = 'INSERT' THEN
        IF NEW.status <> 'draft' THEN
            RAISE EXCEPTION 'Dokumen baru wajib dibuat dengan status draft terlebih dahulu.';
        END IF;
        RETURN NEW;
    END IF;

    IF TG_OP = 'DELETE' THEN
        IF OLD.status <> 'draft' THEN
            RAISE EXCEPTION 'Dokumen berstatus % tidak boleh dihapus. Gunakan pembatalan (cancelled).', OLD.status;
        END IF;
        RETURN OLD;
    END IF;

    IF OLD.status = 'cancelled' THEN
        RAISE EXCEPTION 'Dokumen yang sudah dibatalkan terkunci permanen.';
    END IF;

    IF OLD.status = 'posted' THEN
        IF OLD.type = 'reversal' THEN
            RAISE EXCEPTION 'Dokumen reversal terkunci permanen dan tidak boleh dibatalkan.';
        END IF;
        IF NEW.status <> 'cancelled' THEN
            RAISE EXCEPTION 'Dokumen posted terkunci. Perubahan hanya diizinkan menjadi cancelled.';
        END IF;

        IF NEW.code IS DISTINCT FROM OLD.code
           OR NEW.type IS DISTINCT FROM OLD.type
           OR NEW.transaction_date IS DISTINCT FROM OLD.transaction_date
           OR NEW.reference_no IS DISTINCT FROM OLD.reference_no
           OR NEW.partner_id IS DISTINCT FROM OLD.partner_id
           OR NEW.reversal_of_id IS DISTINCT FROM OLD.reversal_of_id
           OR NEW.idempotency_key IS DISTINCT FROM OLD.idempotency_key
           OR NEW.attachment_path IS DISTINCT FROM OLD.attachment_path
           OR NEW.user_id IS DISTINCT FROM OLD.user_id
           OR NEW.posted_by IS DISTINCT FROM OLD.posted_by
           OR NEW.posted_at IS DISTINCT FROM OLD.posted_at
           OR NEW.notes IS DISTINCT FROM OLD.notes THEN
            RAISE EXCEPTION 'Field inti dokumen posted tidak boleh diubah saat pembatalan.';
        END IF;
    END IF;

    IF OLD.status = 'draft' AND NEW.status = 'cancelled' THEN
        RAISE EXCEPTION 'Dokumen draft tidak perlu dibatalkan; hapus langsung jika tidak dipakai.';
    END IF;

    IF OLD.status = 'draft' AND NEW.status = 'posted' THEN
        IF NOT EXISTS (SELECT 1 FROM stock_transaction_items WHERE transaction_id = NEW.id) THEN
            RAISE EXCEPTION 'Dokumen tanpa item tidak boleh di-post.';
        END IF;
        IF EXISTS (
            SELECT 1 FROM stock_transaction_items
            WHERE transaction_id = NEW.id
              AND (stock_before IS NULL OR stock_after IS NULL OR avg_cost_after IS NULL)
        ) THEN
            RAISE EXCEPTION 'Snapshot stok (stock_before, stock_after, avg_cost_after) wajib diisi sebelum dokumen di-post.';
        END IF;
        IF NEW.type IN ('opening', 'in') AND EXISTS (
            SELECT 1 FROM stock_transaction_items WHERE transaction_id = NEW.id AND direction <> 'in'
        ) THEN
            RAISE EXCEPTION 'Transaksi bertipe % hanya boleh berisi item direction = in.', NEW.type;
        END IF;
        IF NEW.type = 'out' AND EXISTS (
            SELECT 1 FROM stock_transaction_items WHERE transaction_id = NEW.id AND direction <> 'out'
        ) THEN
            RAISE EXCEPTION 'Transaksi bertipe out hanya boleh berisi item direction = out.';
        END IF;
        IF NEW.type = 'reversal' AND EXISTS (
            SELECT 1 FROM stock_transactions
            WHERE id = NEW.reversal_of_id
              AND (type = 'reversal' OR status NOT IN ('posted', 'cancelled'))
        ) THEN
            RAISE EXCEPTION 'Reversal hanya boleh merujuk transaksi non-reversal yang sudah posted atau cancelled.';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_01_guard_stock_transactions
    BEFORE INSERT OR UPDATE OR DELETE ON stock_transactions
    FOR EACH ROW EXECUTE FUNCTION fn_guard_stock_transactions();

CREATE OR REPLACE FUNCTION fn_guard_stock_transaction_items()
RETURNS TRIGGER LANGUAGE plpgsql AS $$
DECLARE
    v_status VARCHAR(20);
BEGIN
    IF TG_OP = 'DELETE' THEN
        SELECT status INTO v_status FROM stock_transactions WHERE id = OLD.transaction_id;
        IF FOUND AND v_status <> 'draft' THEN
            RAISE EXCEPTION 'Item transaksi pada dokumen berstatus % tidak boleh dihapus.', v_status;
        END IF;
        RETURN OLD;
    END IF;

    SELECT status INTO v_status FROM stock_transactions WHERE id = NEW.transaction_id;
    IF NOT FOUND OR v_status <> 'draft' THEN
        RAISE EXCEPTION 'Item transaksi hanya boleh ditambah/diubah pada dokumen berstatus draft.';
    END IF;

    IF TG_OP = 'UPDATE' AND NEW.transaction_id IS DISTINCT FROM OLD.transaction_id THEN
        SELECT status INTO v_status FROM stock_transactions WHERE id = OLD.transaction_id;
        IF NOT FOUND OR v_status <> 'draft' THEN
            RAISE EXCEPTION 'Item transaksi tidak boleh dipindahkan dari dokumen non-draft.';
        END IF;
    END IF;

    RETURN NEW;
END;
$$;

CREATE TRIGGER trg_guard_stock_transaction_items
    BEFORE INSERT OR UPDATE OR DELETE ON stock_transaction_items
    FOR EACH ROW EXECUTE FUNCTION fn_guard_stock_transaction_items();

CREATE TRIGGER trg_updated_users BEFORE UPDATE ON users FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
CREATE TRIGGER trg_updated_categories BEFORE UPDATE ON categories FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
CREATE TRIGGER trg_updated_partners BEFORE UPDATE ON partners FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
CREATE TRIGGER trg_updated_products BEFORE UPDATE ON products FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
CREATE TRIGGER trg_02_updated_stock_transactions BEFORE UPDATE ON stock_transactions FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();
CREATE TRIGGER trg_updated_stock_transaction_items BEFORE UPDATE ON stock_transaction_items FOR EACH ROW EXECUTE FUNCTION fn_set_updated_at();

ALTER TABLE users ENABLE ROW LEVEL SECURITY;
ALTER TABLE categories ENABLE ROW LEVEL SECURITY;
ALTER TABLE partners ENABLE ROW LEVEL SECURITY;
ALTER TABLE products ENABLE ROW LEVEL SECURITY;
ALTER TABLE stock_transactions ENABLE ROW LEVEL SECURITY;
ALTER TABLE stock_transaction_items ENABLE ROW LEVEL SECURITY;
SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
ALTER TABLE stock_transaction_items DISABLE ROW LEVEL SECURITY;
ALTER TABLE stock_transactions DISABLE ROW LEVEL SECURITY;
ALTER TABLE products DISABLE ROW LEVEL SECURITY;
ALTER TABLE partners DISABLE ROW LEVEL SECURITY;
ALTER TABLE categories DISABLE ROW LEVEL SECURITY;
ALTER TABLE users DISABLE ROW LEVEL SECURITY;

DROP TRIGGER IF EXISTS trg_updated_stock_transaction_items ON stock_transaction_items;
DROP TRIGGER IF EXISTS trg_02_updated_stock_transactions ON stock_transactions;
DROP TRIGGER IF EXISTS trg_updated_products ON products;
DROP TRIGGER IF EXISTS trg_updated_partners ON partners;
DROP TRIGGER IF EXISTS trg_updated_categories ON categories;
DROP TRIGGER IF EXISTS trg_updated_users ON users;

DROP TRIGGER IF EXISTS trg_guard_stock_transaction_items ON stock_transaction_items;
DROP TRIGGER IF EXISTS trg_01_guard_stock_transactions ON stock_transactions;

DROP FUNCTION IF EXISTS fn_guard_stock_transaction_items();
DROP FUNCTION IF EXISTS fn_guard_stock_transactions();
DROP FUNCTION IF EXISTS fn_set_updated_at();
SQL);
    }
};
