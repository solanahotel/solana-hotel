<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Solana "draw a badge" payment intents (paid in SOL, same flow as Solana Club).
 *
 * The table already exists on the live DB (created by hand) WITH the unique constraints below,
 * so this migration is guarded by hasTable() — it only creates the table on fresh installs.
 * The UNIQUE on `reference` and `tx_signature` is the replay/double-grant protection and must
 * never be dropped: one Solana Pay reference per intent, one on-chain tx grants exactly once.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('solana_badge_intents')) {
            return;
        }

        Schema::create('solana_badge_intents', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id')->index();
            $table->string('wallet_address', 64);              // payer wallet (bound to the buyer)
            $table->unsignedBigInteger('sol_lamports');        // required SOL (lamports), locked at intent
            $table->decimal('sol_price', 18, 6)->default(0);   // locked SOL/USD at intent creation
            $table->string('reference', 64)->unique();         // per-intent Solana Pay reference pubkey
            $table->string('treasury', 64);                    // recipient snapshot
            $table->mediumText('badge_data');                  // the badge image/definition being purchased
            $table->string('badge_name', 255)->nullable();
            $table->string('badge_desc', 255)->nullable();
            $table->string('status', 16)->default('pending');  // pending|paid|expired|failed
            $table->string('tx_signature', 128)->nullable()->unique(); // dedup: one tx = one grant
            $table->timestamp('granted_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solana_badge_intents');
    }
};
