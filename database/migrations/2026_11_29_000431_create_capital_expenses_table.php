<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('capital_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // 'modal' or 'pengeluaran'
            $table->string('category', 80);
            $table->string('title');
            $table->decimal('amount', 15, 2);
            $table->dateTime('recorded_at');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['type', 'recorded_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('capital_expenses');
    }
};
