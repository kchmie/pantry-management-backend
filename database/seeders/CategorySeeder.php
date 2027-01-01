<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            'Nabiał i jaja',
            'Pieczywo',
            'Owoce i warzywa',
            'Mięso i wędliny',
            'Ryby i owoce morza',
            'Produkty suche i zbożowe',
            'Napoje, kawa i herbata',
            'Przyprawy, zioła i dodatki',
            'Konserwy i przetwory',
            'Oleje, tłuszcze i sosy',
            'Słodycze i przekąski',
            'Mrożonki',
            'Dania gotowe',
            'Inne',
        ];
        foreach ($categories as $name) {
            Category::firstOrCreate([
                'name' => $name,
            ]);
        }
    }
}
