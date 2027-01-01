<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProductRequest extends FormRequest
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
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->has('name')) {
                    return;
                }

                $household = $this->route('household');

                $exists = Product::where('household_id', $household->id)
                    ->whereRaw('LOWER(name) = LOWER(?)', [
                        $this->input('name'),
                    ])
                    ->exists();

                if ($exists) {
                    $validator->errors()->add(
                        'name',
                        'A product with this name already exists.'
                    );
                }
            },
        ];
    }
}
