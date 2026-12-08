<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Directional debt payments. from_member_id is the debtor (payer) and
     * to_member_id is the creditor (receiver). Cancelling a confirmed row
     * reverses the financial effect because reads keep status = confirmed only.
     * The row itself stays for audit.
     */
    public function up(): void
    {
        Schema::create('settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('housing_id')->constrained('housings')->restrictOnDelete();
            $table->foreignId('from_member_id')->constrained('housing_members')->restrictOnDelete();
            $table->foreignId('to_member_id')->constrained('housing_members')->restrictOnDelete();
            $table->decimal('amount', 12, 2);
            $table->dateTime('paid_at');
            $table->string('status', 20);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('housing_members')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('housing_members')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('housing_members')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['housing_id', 'status', 'paid_at']);
            $table->index(['from_member_id', 'to_member_id', 'status']);
            $table->index(['housing_id', 'status']);
        });

        $driver = Schema::getConnection()->getDriverName();

        if ($driver === 'mysql') {
            Schema::getConnection()->statement(
                'ALTER TABLE settlements ADD CONSTRAINT settlements_no_self CHECK (from_member_id <> to_member_id)'
            );
            Schema::getConnection()->statement(
                'ALTER TABLE settlements ADD CONSTRAINT settlements_positive_amount CHECK (amount > 0)'
            );
        }

        if ($driver === 'sqlite') {
            DB::statement(
                'CREATE TRIGGER settlements_no_self
                BEFORE INSERT ON settlements
                FOR EACH ROW
                WHEN NEW.from_member_id = NEW.to_member_id
                BEGIN
                    SELECT RAISE(ABORT, \'from and to must differ\');
                END'
            );
            DB::statement(
                'CREATE TRIGGER settlements_positive_amount
                BEFORE INSERT ON settlements
                FOR EACH ROW
                WHEN NEW.amount <= 0
                BEGIN
                    SELECT RAISE(ABORT, \'amount must be positive\');
                END'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('settlements');
    }
};
