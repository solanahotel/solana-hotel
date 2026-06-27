<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Solana Hotel: each room layout is a limited mint — only N (config economy.room_stock.limit,
        // default 20) of each model may EVER be created. `sold` is a permanent counter that only ever
        // goes up (deleting a room does NOT free a slot). The emulator increments it on create; the
        // client reads it (via RoomStockController) to show "X left" / "Sold out" in the create popup.
        if (! Schema::hasTable('room_model_stock')) {
            Schema::create('room_model_stock', function (Blueprint $table) {
                $table->string('model', 64)->primary();   // e.g. "model_a" (matches rooms.model)
                $table->unsignedInteger('sold')->default(0);
            });

            // Seed from rooms that already exist so current rooms count toward each model's mint.
            DB::statement('INSERT INTO room_model_stock (model, sold) SELECT model, COUNT(*) FROM rooms GROUP BY model ON DUPLICATE KEY UPDATE sold = VALUES(sold)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('room_model_stock');
    }
};
