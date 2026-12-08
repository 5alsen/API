<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('housing_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('housing_id')->constrained('housings')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('display_name');
            $table->string('role');
            $table->string('status');
            $table->timestamp('joined_at');
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->unique(['housing_id', 'user_id']);
            $table->index(['housing_id', 'status']);
            $table->index(['housing_id', 'role']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('housing_members');
    }
};
