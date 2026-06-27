<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Dedup for the visit_rooms / room_visitors faucets: one row per (visitor, room, day).
        if (! Schema::hasTable('economy_room_visits')) {
            Schema::create('economy_room_visits', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->unsignedInteger('room_id');
                $table->date('visit_date');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'room_id', 'visit_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_room_visits');
    }
};
