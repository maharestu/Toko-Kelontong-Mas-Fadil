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
        Schema::table('deliveries', function (Blueprint $table) {
            $table->timestamp('picked_up_at')->nullable()->after('started_at');
            $table->timestamp('arrived_at')->nullable()->after('picked_up_at');
            $table->string('recipient_name')->nullable()->after('courier_id');
            $table->string('proof_photo')->nullable()->after('recipient_name');
            $table->text('delivery_notes')->nullable()->after('proof_photo');
            $table->decimal('cash_collected_amount', 15, 2)->default(0)->after('delivery_notes');
            $table->timestamp('cash_deposited_at')->nullable()->after('cash_collected_amount');
            $table->index(['courier_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deliveries', function (Blueprint $table) {
            $table->dropIndex(['courier_id', 'status']);
            $table->dropColumn([
                'picked_up_at',
                'arrived_at',
                'recipient_name',
                'proof_photo',
                'delivery_notes',
                'cash_collected_amount',
                'cash_deposited_at',
            ]);
        });
    }
};
