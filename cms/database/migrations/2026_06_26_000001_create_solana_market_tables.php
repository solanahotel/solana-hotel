<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // On-chain $HOTEL marketplace purchase intents. Mirrors solana_club_intents:
        // one intent ↔ one reference ↔ one finalized payment tx (tx_signature unique = replay-safe).
        Schema::create('solana_market_intents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->index();        // buyer
            $table->unsignedBigInteger('listing_id')->index();
            $table->string('wallet_address', 64);               // buyer wallet (payer, bound)
            $table->string('seller_wallet', 64);                // 95% recipient (seller wallet snapshot)
            $table->string('treasury', 64);                     // 5% recipient (treasury snapshot)
            $table->string('mint', 64);                         // $HOTEL mint snapshot
            $table->decimal('hotel_price', 20, 6);              // human price snapshot (display)
            // Raw token base-unit amounts (string + bcmath to stay overflow-safe for any token).
            $table->string('amount_raw', 40);                   // total = seller + fee
            $table->string('seller_raw', 40);                   // 95%
            $table->string('fee_raw', 40);                      // 5%
            $table->string('reference', 64)->unique();          // per-intent Solana Pay reference
            $table->string('status', 16)->default('pending');   // pending|paid|expired|failed
            $table->string('tx_signature', 128)->nullable()->unique(); // dedup: one tx = one purchase
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['listing_id', 'status']);
            $table->index(['user_id', 'status']);
        });

        // Offline-capable "Solana Hotel" popup queue. The emulator flushes a user's rows on login
        // (and immediately via RCON when they're online), then deletes them.
        Schema::create('marketplace_pending_popups', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->index();
            $table->string('title', 64)->default('Solana Hotel');
            $table->text('message');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solana_market_intents');
        Schema::dropIfExists('marketplace_pending_popups');
    }
};
