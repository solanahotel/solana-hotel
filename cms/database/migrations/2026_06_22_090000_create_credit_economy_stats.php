<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_economy_stats', function (Blueprint $table) {
            $table->id();
            $table->date('stat_date')->unique();
            $table->unsignedBigInteger('total_supply')->default(0);
            $table->unsignedBigInteger('minted_today')->default(0);
            $table->unsignedBigInteger('burned_today')->default(0);
            $table->bigInteger('net_change')->default(0);
            $table->unsignedInteger('active_players')->default(0);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_economy_stats');
    }
};
