<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inventory_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('household_id')
                ->constrained()
                ->cascadeOnDelete();
            $table->foreignId('product_id')
                ->constrained()
                ->noActionOnDelete();
            $table->foreignId('storage_location_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->decimal('quantity', 10, 3);
            $table->string('unit', 10);
            $table->date('expiration_date')->nullable();
            $table->index('household_id');
            $table->index('product_id');
            $table->index('storage_location_id');
            $table->timestamps();

        });
        DB::statement(
            'ALTER TABLE inventory_items
     ADD CONSTRAINT inventory_items_quantity_positive
     CHECK (quantity > 0)'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inventory_items');
    }
};
