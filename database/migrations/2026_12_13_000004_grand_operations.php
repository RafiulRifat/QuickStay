<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('bookings', function(Blueprint $t) {
            $t->json('package')->nullable();
            $t->text('requests')->nullable();
            $t->string('channel')->default('online');
        });
        Schema::table('users', function(Blueprint $t) {
            $t->string('department')->nullable();
        });
        Schema::table('room_numbers', function(Blueprint $t) {
            $t->string('condition')->default('ready');
        });
        Schema::create('hotel_settings', function(Blueprint $t) {
            $t->string('key')->primary();
            $t->text('value');
        });
        Schema::create('hotel_orders', function(Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('booking_id')->nullable()->constrained();
            $t->string('service');
            $t->string('selection');
            $t->date('day');
            $t->string('slot');
            $t->integer('party');
            $t->unsignedBigInteger('amount');
            $t->text('note')->nullable();
            $t->string('state')->default('requested');
            $t->text('reply')->nullable();
            $t->timestamps();
            $t->index(['service','day','state']);
        });
        Schema::create('stay_payments', function(Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->constrained();
            $t->uuid('reference')->unique();
            $t->string('method');
            $t->bigInteger('paisa');
            $t->string('state');
            $t->timestamps();
        });
        Schema::create('saved_rooms', function(Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('room_id')->constrained()->cascadeOnDelete();
            $t->primary(['user_id','room_id']);
        });
        Schema::create('stay_reviews', function(Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained();
            $t->integer('stars');
            $t->text('comment');
            $t->boolean('published')->default(false);
            $t->timestamps();
        });
        Schema::create('hotel_log', function(Blueprint $t) {
            $t->id();
            $t->foreignId('actor')->constrained('users');
            $t->string('event');
            $t->string('record');
            $t->timestamp('created_at');
        });
        DB::table('rooms')->where('short_desc','Sample accommodation for demonstration only.')->update(['total_child'=>'1']);
    }

    public function down(): void
    {
        foreach (['hotel_log','stay_reviews','saved_rooms','stay_payments','hotel_orders','hotel_settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('bookings', fn(Blueprint $t) => $t->dropColumn(['package','requests','channel']));
        Schema::table('users', fn(Blueprint $t) => $t->dropColumn('department'));
        Schema::table('room_numbers', fn(Blueprint $t) => $t->dropColumn('condition'));
    }
};
