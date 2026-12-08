<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Append-only audit log. Rows are written once during purchase confirmation
     * and never updated or deleted. Exclusion from balances happens via
     * purchases.status != 'confirmed', not by deleting rows.
     *
     * restrictOnDelete: a housing, purchase, or member delete must not erase ledger rows.
     */
    public function up(): void
    {
        Schema::create('purchase_debt_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('housing_id')->constrained('housings')->restrictOnDelete();
            $table->foreignId('purchase_id')->constrained('purchases')->restrictOnDelete();
            $table->foreignId('debtor_member_id')->constrained('housing_members')->restrictOnDelete();
            $table->foreignId('creditor_member_id')->constrained('housing_members')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamp('created_at')->useCurrent();

            $table->unique(
                ['purchase_id', 'debtor_member_id', 'creditor_member_id'],
                'purchase_debt_allocations_unique'
            );
            $table->index('purchase_id');
            $table->index(['housing_id', 'debtor_member_id']);
            $table->index(['housing_id', 'creditor_member_id']);
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE purchase_debt_allocations ADD CONSTRAINT purchase_debt_allocations_no_self_debt CHECK (debtor_member_id <> creditor_member_id)'
            );
        }

        if ($driver === 'sqlite') {
            DB::statement(
                'CREATE TRIGGER purchase_debt_allocations_no_self_debt
                BEFORE INSERT ON purchase_debt_allocations
                FOR EACH ROW
                WHEN NEW.debtor_member_id = NEW.creditor_member_id
                BEGIN
                    SELECT RAISE(ABORT, \'debtor and creditor must differ\');
                END'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_debt_allocations');
    }
};
