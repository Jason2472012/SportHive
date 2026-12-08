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
        Schema::table('courts', function (Blueprint $table) {
            $table->time('open_time')->default('08:00:00')->after('name');
            $table->time('close_time')->default('23:00:00')->after('open_time');
            $table->decimal('hourly_rate', 12, 2)->default(100000)->after('close_time');
            $table->text('description')->nullable()->after('hourly_rate');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->unsignedInteger('court_id')->nullable()->after('user_id');
            $table->string('booking_code', 50)->nullable()->unique()->after('id');
            $table->date('booking_date')->nullable()->after('slot_id');
            $table->time('start_time')->nullable()->after('booking_date');
            $table->time('end_time')->nullable()->after('start_time');
            $table->unsignedInteger('duration_hours')->default(1)->after('end_time');
            $table->timestamp('expires_at')->nullable()->after('paid_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('courts', function (Blueprint $table) {
            $table->dropColumn(['open_time', 'close_time', 'hourly_rate', 'description']);
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['court_id', 'booking_code', 'booking_date', 'start_time', 'end_time', 'duration_hours', 'expires_at']);
        });
    }
};
