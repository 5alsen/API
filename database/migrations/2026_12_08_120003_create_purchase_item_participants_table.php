<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * restrictOnDelete: consumption shares are not cascaded away with a member delete.
     * They are removed only with an explicit draft item or purchase delete.
     */
    public function up(): void
    {
        Schema::create('purchase_item_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_item_id')->constrained('purchase_items')->restrictOnDelete();
            $table->foreignId('member_id')->constrained('housing_members')->restrictOnDelete();
            $table->decimal('share_amount', 12, 2);
            $table->timestamps();

            $table->unique(['purchase_item_id', 'member_id']);
            $table->index('member_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_item_participants');
    }
};
