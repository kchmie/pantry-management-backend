<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('
            CREATE UNIQUE INDEX products_household_name_unique
            ON products (household_id, LOWER(name))
            WHERE household_id IS NOT NULL
        ');
    }

    public function down(): void
    {
        DB::statement('
            DROP INDEX IF EXISTS products_household_name_unique
        ');
    }
};
