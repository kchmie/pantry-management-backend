<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('seeders/data/products.csv');

        $handle = fopen($path, 'r');

        if ($handle === false) {
            throw new RuntimeException('Cannot open products.csv');
        }

        try {
            $header = fgetcsv($handle, 0, ';', '"', '');

            if ($header !== ['name', 'category']) {
                throw new RuntimeException('Invalid CSV header');
            }

            DB::transaction(function () use ($handle) {
                while (($row = fgetcsv($handle, 0, ';', '"', '')) !== false) {
                    if ($row === [null]) {
                        continue;
                    }
                    if (count($row) !== 2) {
                        throw new RuntimeException('Invalid CSV row');
                    }

                    $name = trim($row[0] ?? '');
                    $categoryName = trim($row[1] ?? '');

                    if ($name === '' || $categoryName === '') {
                        throw new RuntimeException(
                            'Empty product or category name'
                        );
                    }

                    $category = Category::where('name', $categoryName)
                        ->first();

                    if ($category === null) {
                        throw new RuntimeException(
                            "Category not found: $categoryName"
                        );
                    }

                    Product::firstOrCreate(
                        [
                            'name' => $name,
                            'household_id' => null,
                        ],
                        [
                            'category_id' => $category->id,
                        ]
                    );
                }
            });
        } finally {
            fclose($handle);
        }
    }
}
