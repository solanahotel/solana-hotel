<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('economy_notifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('user_id');
            $table->text('message');
            $table->boolean('delivered')->default(false);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('delivered_at')->nullable();
            $table->index(['user_id', 'delivered']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_notifications');
    }
};
