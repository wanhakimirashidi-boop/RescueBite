<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_listings', function (Blueprint $table) {
            $table->dateTime('pickup_start_at')->nullable()->after('expiry_time');
        });
    }

    public function down(): void
    {
        Schema::table('food_listings', function (Blueprint $table) {
            $table->dropColumn('pickup_start_at');
        });
    }
};
