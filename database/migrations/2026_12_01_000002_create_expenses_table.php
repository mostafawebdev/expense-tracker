<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->date('spent_on');
            $table->string('vendor', 120);
            $table->string('description', 200)->nullable();
            $table->unsignedInteger('amount_cents');
            $table->unsignedInteger('vat_cents')->default(0);
            $table->string('currency', 3)->default('EGP');
            $table->string('payment_method', 20)->default('card');
            $table->string('receipt_path', 255)->nullable();
            $table->string('receipt_name', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'spent_on']);
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
