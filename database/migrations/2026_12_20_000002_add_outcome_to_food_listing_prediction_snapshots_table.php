<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_listing_prediction_snapshots', function (Blueprint $table) {
            $table->unsignedInteger('unsold_quantity')->nullable();
            $table->dateTime('outcome_recorded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('food_listing_prediction_snapshots', function (Blueprint $table) {
            $table->dropColumn(['unsold_quantity', 'outcome_recorded_at']);
        });
    }
};
