<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A student who paid once for a whole class (in one teaching language).
 *
 * One row per student + class + language. While the row exists, every lesson
 * of that class in that language is unlocked, including lessons added later;
 * if includes_materials is true, so are its study-material PDFs.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_bundle_payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('class_id')->constrained('classes')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('users')->onDelete('cascade');
            $table->string('language', 5)->default('en');

            $table->boolean('includes_materials')->default(false);
            $table->unsignedInteger('amount_paid')->default(0);

            $table->foreignId('payment_transaction_id')
                ->nullable()
                ->constrained('payment_transactions')
                ->nullOnDelete();

            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'student_id', 'language'], 'unique_class_student_language');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('class_bundle_payments');
    }
};
