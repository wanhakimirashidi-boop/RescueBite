<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // adds "delete_at" to users & food_listings
    public function up(): void
    {

    // this feature used to keep data history instead of deleting permanently
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });

        Schema::table('food_listings', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('food_listings', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
