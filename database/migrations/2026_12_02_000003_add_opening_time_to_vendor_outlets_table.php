<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendor_outlets', function (Blueprint $table) {
            $table->time('opening_time')->nullable()->after('outlet_location');
        });
    }

    public function down(): void
    {
        Schema::table('vendor_outlets', function (Blueprint $table) {
            $table->dropColumn('opening_time');
        });
    }
};
