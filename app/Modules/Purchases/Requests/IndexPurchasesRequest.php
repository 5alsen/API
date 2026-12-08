<?php

namespace App\Modules\Purchases\Requests;

use App\Modules\Purchases\Enums\PurchaseStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexPurchasesRequest extends FormRequest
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
            'status' => ['sometimes', Rule::enum(PurchaseStatus::class)],
            'created_by' => [
                'sometimes',
                'integer',
                Rule::exists('housing_members', 'id')->where(fn ($query) => $query->where('housing_id', $this->currentHousingId())),
            ],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date'],
            'search' => ['sometimes', 'string', 'max:200'],
            'sort' => ['sometimes', Rule::in(['created_at', 'purchased_at', 'total_amount'])],
            'include' => ['sometimes', 'string', function (string $attribute, mixed $value, \Closure $fail): void {
                $allowed = ['items', 'payments', 'participants', 'items.participants', 'allocations'];

                foreach (explode(',', (string) $value) as $part) {
                    $part = trim($part);

                    if ($part !== '' && ! in_array($part, $allowed, true)) {
                        $fail(__('validation.in', ['attribute' => __('validation.attributes.include')]));
                    }
                }
            }],
        ];
    }
}
