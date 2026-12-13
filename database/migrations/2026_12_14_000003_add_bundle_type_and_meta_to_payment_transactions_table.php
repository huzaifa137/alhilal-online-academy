<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets whole-class payments run through the same MarzPay initiate -> webhook
 * pipeline as lesson / material payments:
 *   - 'bundle' becomes an allowed payment_type (payable_id = class id);
 *   - `meta` carries what the webhook needs later (language, with materials).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement("ALTER TABLE payment_transactions MODIFY COLUMN payment_type ENUM('class', 'lesson', 'material', 'bundle') NOT NULL");

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->json('meta')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('meta');
        });

        DB::statement("DELETE FROM payment_transactions WHERE payment_type = 'bundle'");
        DB::statement("ALTER TABLE payment_transactions MODIFY COLUMN payment_type ENUM('class', 'lesson', 'material') NOT NULL");
    }
};
