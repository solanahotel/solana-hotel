<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('auction_listings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('seller_id');
            $table->unsignedInteger('base_item_id');
            $table->text('item_ids');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedInteger('start_bid');
            $table->unsignedInteger('current_bid')->default(0);
            $table->unsignedInteger('current_bidder_id')->nullable();
            $table->unsignedTinyInteger('duration_hours');
            $table->timestamp('ends_at');
            $table->enum('status', ['active', 'sold', 'expired', 'cancelled'])->default('active');
            $table->unsignedInteger('buyer_id')->nullable();
            $table->string('seller_ip', 45)->nullable();
            $table->string('buyer_ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('sold_at')->nullable();

            $table->index('seller_id');
            $table->index(['status', 'ends_at']);
            $table->index('current_bidder_id');
        });

        Schema::create('auction_bids', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('auction_id');
            $table->unsignedInteger('bidder_id');
            $table->unsignedInteger('amount');
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('auction_id');
            $table->index('bidder_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('auction_bids');
        Schema::dropIfExists('auction_listings');
    }
};
