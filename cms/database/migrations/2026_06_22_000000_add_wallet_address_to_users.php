<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'wallet_address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('wallet_address', 64)->nullable()->unique()->after('mail');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'wallet_address')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('wallet_address');
            });
        }
    }
};
