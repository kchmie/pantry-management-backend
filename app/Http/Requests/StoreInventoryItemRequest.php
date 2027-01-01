<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $household = $this->route('household');

        return $household->users()
            ->where('users.id', $this->user()->id)
            ->exists();
    }

    public function rules(): array
    {
        $household = $this->route('household');

        return [
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where(function ($query) use ($household) {
                        $query->where(function ($query) use ($household) {
                            $query->whereNull('household_id')
                                ->orWhere('household_id', $household->id);
                        });
                    }),
            ],

            'storage_location_id' => [
                'nullable',
                'integer',
                Rule::exists('storage_locations', 'id')
                    ->where('household_id', $household->id),
            ],

            'quantity' => [
                'required',
                'numeric',
                'decimal:0,3',
                'min:0.001',
                'max:9999999.999',
            ],

            'unit' => [
                'required',
                'string',
                Rule::in(['szt', 'g', 'kg', 'ml', 'l']),
            ],

            'expiration_date' => [
                'nullable',
                'date_format:Y-m-d',
            ],
        ];
    }
}
