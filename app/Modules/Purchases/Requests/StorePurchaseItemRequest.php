<?php

namespace App\Modules\Purchases\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePurchaseItemRequest extends FormRequest
{
    use ResolvesCurrentHousing;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where(fn ($query) => $query
                    ->where('housing_id', $this->currentHousingId())
                    ->where('is_active', true)),
            ],
            'product_name' => ['required', 'string', 'min:1', 'max:200'],
            'quantity' => ['required', 'numeric', 'gt:0', 'lte:999999.999', 'decimal:0,3'],
            'unit_price' => ['required', 'numeric', 'gt:0', 'lte:9999999999.99', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
