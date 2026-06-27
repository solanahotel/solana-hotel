<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solana_club_intents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->index();
            $table->string('wallet_address', 64);          // payer wallet (bound to the buyer)
            $table->string('plan', 8);                      // 1 / 3 / 6 / 12
            $table->unsignedSmallInteger('plan_months');
            $table->unsignedInteger('plan_days');
            $table->unsignedInteger('usd_cents');           // price in USD cents
            $table->unsignedBigInteger('sol_lamports');     // required SOL (lamports), locked
            $table->decimal('sol_price', 18, 6);            // locked SOL/USD at intent creation
            $table->string('reference', 64)->unique();      // per-intent Solana Pay reference pubkey
            $table->string('treasury', 64);                 // recipient snapshot
            $table->string('status', 16)->default('pending'); // pending|paid|expired|failed
            $table->string('tx_signature', 128)->nullable()->unique(); // dedup: one tx = one grant
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solana_club_intents');
    }
};
