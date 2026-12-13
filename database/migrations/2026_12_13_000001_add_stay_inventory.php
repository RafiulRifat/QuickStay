<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->uuid('reference')->nullable()->unique();
            $table->unsignedBigInteger('total_paisa')->nullable();
            $table->string('stay_status')->nullable();
            $table->index(['user_id', 'check_in']);
        });
        Schema::create('unit_nights', function (Blueprint $table) {
            $table->foreignId('room_number_id')->constrained('room_numbers')->restrictOnDelete();
            $table->date('stay_date');
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->primary(['room_number_id', 'stay_date']);
            $table->index('booking_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_nights');
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropIndex(['user_id', 'check_in']);
            $table->dropUnique(['reference']);
        });
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['reference', 'total_paisa', 'stay_status']);
        });
    }
};
