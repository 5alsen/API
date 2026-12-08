<?php

namespace App\Modules\Finance\Requests;

use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Requests\ResolvesCurrentHousing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DebtRequest extends FormRequest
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
        $member = Rule::exists(HousingMember::class, 'id')->where(
            fn ($query) => $query->where('housing_id', $this->currentHousingId())
        );

        return [
            'debtor_id' => ['sometimes', 'nullable', 'integer', $member],
            'creditor_id' => ['sometimes', 'nullable', 'integer', $member],
            'min_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'per_page' => ['sometimes', 'nullable'],
            'page' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
