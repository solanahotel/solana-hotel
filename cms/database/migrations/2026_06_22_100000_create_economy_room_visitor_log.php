<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('economy_room_visitor_log', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('owner_id');
            $table->unsignedInteger('visitor_id');
            $table->date('visit_date');
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['owner_id', 'visitor_id', 'visit_date']);
            $table->index('owner_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('economy_room_visitor_log');
    }
};
