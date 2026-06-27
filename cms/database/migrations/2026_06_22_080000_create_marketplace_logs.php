<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_logs', function (Blueprint $table) {
            $table->id();
            $table->enum('event_type', ['list','buy','cancel','expire','bid','outbid','auction_win','auction_expire']);
            $table->enum('section', ['item_market','credit_exchange','auction']);
            $table->unsignedInteger('seller_id')->nullable();
            $table->unsignedInteger('buyer_id')->nullable();
            $table->unsignedBigInteger('listing_id')->nullable();
            $table->unsignedInteger('base_item_id')->nullable();
            $table->unsignedInteger('credit_amount')->default(0);
            $table->decimal('hotel_amount', 18, 6)->default(0);
            $table->unsignedInteger('fee_amount')->default(0);
            $table->string('fee_currency', 10)->nullable();
            $table->string('seller_ip', 45)->nullable();
            $table->string('buyer_ip', 45)->nullable();
            $table->string('tx_signature', 128)->nullable();
            $table->enum('status', ['active','pending','completed','cancelled','expired','failed'])->default('active');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('completed_at')->nullable();

            $table->index('seller_id');
            $table->index('buyer_id');
            $table->index(['section', 'event_type']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketplace_logs');
    }
};
