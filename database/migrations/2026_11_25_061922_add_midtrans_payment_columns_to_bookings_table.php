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
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('order_number', 100)->nullable()->unique()->after('id');
            $table->unsignedBigInteger('gross_amount')->default(0)->after('total_price');
            $table->string('snap_token')->nullable()->after('gross_amount');
            $table->string('payment_type', 50)->nullable()->after('payment_ref');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn([
                'order_number',
                'gross_amount',
                'snap_token',
                'payment_type',
            ]);
        });
    }
};
