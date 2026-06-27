<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Slot machine spin audit log (credit moves also land in economy_credit_log).
        if (! Schema::hasTable('economy_slot_spins')) {
            Schema::create('economy_slot_spins', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id')->index();
                $table->unsignedInteger('bet');
                $table->unsignedInteger('win')->default(0);
                $table->string('reels', 64);              // e.g. "duck,throne,trophy"
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_slot_spins');
    }
};
