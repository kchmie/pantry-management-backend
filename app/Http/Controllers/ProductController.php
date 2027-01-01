<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Models\Category;
use App\Models\Household;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

class ProductController extends Controller
{
    /**
     * Tworzenie własnego produktu.
     *
     * Tworzy produkt w prywatnym słowniku gospodarstwa
     * i automatycznie przypisuje go do kategorii Inne.
     *
     * Wymaga zalogowania, zweryfikowanego adresu e-mail
     * oraz członkostwa w gospodarstwie.
     *
     * Walidacja odrzuca powtarzające się nazwy własnych
     * produktów niezależnie od wielkości liter.
     *
     * Utworzenie produktu nie powoduje dodania go do zapasów.
     */
    public function store(
        StoreProductRequest $request,
        Household $household
    ): JsonResponse {
        $category = Category::where('name', 'Inne')->firstOrFail();

        try {
            $product = $household->products()->create([
                'name' => $request->validated('name'),
                'category_id' => $category->id,
            ]);
        } catch (UniqueConstraintViolationException $e) {
            if (! str_contains(
                $e->getMessage(),
                'products_household_name_unique'
            )) {
                throw $e;
            }

            throw ValidationException::withMessages([
                'name' => 'A product with this name already exists.',
            ]);
        }

        return response()->json($product->refresh(), 201);
    }
}
