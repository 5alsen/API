<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * restrictOnDelete: a housing or member row cannot be removed while a purchase
     * still references it. Draft deletion removes children explicitly first.
     */
    public function up(): void
    {
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('housing_id')->constrained('housings')->restrictOnDelete();
            $table->string('title', 200);
            $table->decimal('total_amount', 12, 2);
            $table->dateTime('purchased_at');
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('draft');
            $table->foreignId('created_by')->constrained('housing_members')->restrictOnDelete();
            $table->foreignId('confirmed_by')->nullable()->constrained('housing_members')->restrictOnDelete();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('cancelled_by')->nullable()->constrained('housing_members')->restrictOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamps();

            $table->index(['housing_id', 'status', 'purchased_at']);
            $table->index(['housing_id', 'created_by']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchases');
    }
};
