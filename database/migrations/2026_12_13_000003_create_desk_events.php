<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('desk_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('action');
            $table->unsignedBigInteger('cash_paisa');
            $table->timestamp('created_at');
            $table->unique(['booking_id', 'action']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('desk_events');
    }
};
