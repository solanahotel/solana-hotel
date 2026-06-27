<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every credit mint/burn — the net-change ledger (the central-bank lever).
        if (! Schema::hasTable('economy_credit_log')) {
            Schema::create('economy_credit_log', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id')->index();
                $table->enum('direction', ['mint', 'burn']);
                $table->integer('amount');
                $table->string('source', 64);       // daily_login, streak, wheel, starting_grant, achievement, catalog, marketplace_tax…
                $table->string('faucet', 64)->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        // Per-faucet daily accumulation (enforces caps + idempotency). One row per user/faucet/day.
        if (! Schema::hasTable('economy_faucet_claims')) {
            Schema::create('economy_faucet_claims', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->string('faucet', 64);
                $table->date('claim_date');
                $table->integer('amount')->default(0);
                $table->timestamps();
                $table->unique(['user_id', 'faucet', 'claim_date']);
            });
        }

        // Login streak state.
        if (! Schema::hasTable('economy_login_streak')) {
            Schema::create('economy_login_streak', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->primary();
                $table->unsignedInteger('current_streak')->default(0);
                $table->unsignedInteger('best_streak')->default(0);
                $table->date('last_login_date')->nullable();
            });
        }

        // Daily Wheel spins (one per user per day).
        if (! Schema::hasTable('economy_wheel_spins')) {
            Schema::create('economy_wheel_spins', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->date('spin_date');
                $table->string('reward_kind', 16);              // credits | box
                $table->integer('credits')->default(0);
                $table->string('box_tier', 16)->nullable();
                $table->string('box_item', 64)->nullable();     // items_base.item_name granted
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'spin_date']);
            });
        }

        // One-row-per-day economy stats (aggregated from the ledger).
        if (! Schema::hasTable('economy_daily_stats')) {
            Schema::create('economy_daily_stats', function (Blueprint $table) {
                $table->date('stat_date')->primary();
                $table->bigInteger('minted')->default(0);
                $table->bigInteger('burned')->default(0);
                $table->bigInteger('net_change')->default(0);
                $table->unsignedInteger('active_players')->default(0);
                $table->timestamp('updated_at')->useCurrent();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_credit_log');
        Schema::dropIfExists('economy_faucet_claims');
        Schema::dropIfExists('economy_login_streak');
        Schema::dropIfExists('economy_wheel_spins');
        Schema::dropIfExists('economy_daily_stats');
    }
};
