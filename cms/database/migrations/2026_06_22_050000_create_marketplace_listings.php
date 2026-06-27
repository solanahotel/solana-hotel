<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Solana Hotel — custom marketplace listings (dual-currency + quantity bundles).
// Items are escrowed via the emulator RCON bridge (marketplacetransfer) when listed.
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('marketplace_listings')) {
            Schema::create('marketplace_listings', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('seller_id')->index();
                $table->unsignedInteger('base_item_id');           // items_base.id (the furni type)
                $table->text('item_ids');                          // JSON array of escrowed items.id instances
                $table->unsignedInteger('quantity')->default(1);   // stack size (1 listing of X)
                $table->enum('currency', ['credits', 'hotel']);    // Items market = credits, Credits market = $HOTEL
                $table->unsignedInteger('price')->default(0);      // total price in credits (currency=credits)
                $table->decimal('hotel_price', 20, 6)->default(0); // total price in $HOTEL (currency=hotel)
                $table->enum('status', ['active', 'sold', 'cancelled'])->default('active')->index();
                $table->unsignedInteger('buyer_id')->nullable();
                $table->string('seller_ip', 45)->nullable();
                $table->string('buyer_ip', 45)->nullable();
                $table->string('tx_signature', 128)->nullable();   // $HOTEL on-chain settlement (future)
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('sold_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_listings');
    }
};
