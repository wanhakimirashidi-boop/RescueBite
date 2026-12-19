<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('food_listing_prediction_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_listing_id')->unique()->constrained();
            $table->string('category');
            $table->unsignedInteger('initial_quantity');
            $table->decimal('original_price', 8, 2);
            $table->decimal('discounted_price', 8, 2);
            $table->dateTime('pickup_start_at');
            $table->dateTime('pickup_deadline_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('food_listing_prediction_snapshots');
    }
};
