<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('category_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->foreignId('household_id')
                ->nullable()
                ->constrained()
                ->cascadeOnDelete();
            $table->string('barcode')->nullable();
            $table->decimal('package_quantity', 10, 3)->nullable();
            $table->string('package_unit', 10)->nullable();
            $table->index('category_id');
            $table->index('household_id');
            $table->index('barcode');
            $table->timestamps();

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
