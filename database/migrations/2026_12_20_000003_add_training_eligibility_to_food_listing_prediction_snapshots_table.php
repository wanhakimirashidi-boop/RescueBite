<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('food_listing_prediction_snapshots', function (Blueprint $table) {
            $table->boolean('eligible_for_training')->default(false);   // 0 = do not use this snapshot for training, 1 = use this snapshot for training
        });
    }

    public function down(): void
    {
        Schema::table('food_listing_prediction_snapshots', function (Blueprint $table) {
            $table->dropColumn('eligible_for_training');
        });
    }
};
