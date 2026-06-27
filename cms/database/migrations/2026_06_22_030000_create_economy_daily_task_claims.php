<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per (user, daily task, day) — enforces claim-once-per-day per task.
        if (! Schema::hasTable('economy_daily_task_claims')) {
            Schema::create('economy_daily_task_claims', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('user_id');
                $table->string('task_key', 32);
                $table->date('claim_date');
                $table->timestamp('created_at')->useCurrent();
                $table->unique(['user_id', 'task_key', 'claim_date']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_daily_task_claims');
    }
};
