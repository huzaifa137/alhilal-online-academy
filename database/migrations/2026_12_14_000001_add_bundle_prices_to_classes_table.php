<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional "pay once for the whole class" prices, in UGX.
 *
 * Both are NULL by default, which means "use the suggested price": the sum of
 * the class's priced lessons (and, for the second one, its priced study
 * materials too). Setting a value overrides the suggestion for that class.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->unsignedInteger('bundle_price')->nullable()->after('status');
            $table->unsignedInteger('bundle_price_with_materials')->nullable()->after('bundle_price');
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn(['bundle_price', 'bundle_price_with_materials']);
        });
    }
};
