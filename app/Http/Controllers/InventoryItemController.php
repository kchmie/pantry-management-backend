<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInventoryItemRequest;
use App\Models\Household;
use Illuminate\Http\JsonResponse;

class InventoryItemController extends Controller
{
    /**
     * Dodawanie produktu do zapasów.
     *
     * Dodaje produkt ze słownika globalnego lub prywatnego
     * do zapasów wybranego gospodarstwa domowego.
     *
     * Wymaga zalogowania, zweryfikowanego adresu e-mail
     * oraz członkostwa w gospodarstwie.
     *
     * Miejsce przechowywania i data ważności są opcjonalne.
     */
    public function store(
        StoreInventoryItemRequest $request,
        Household $household
    ): JsonResponse {
        $item = $household->inventoryItems()
            ->create($request->validated());

        return response()->json($item->refresh(), 201);
    }
}
