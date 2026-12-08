<?php

namespace App\Modules\Settlements\Requests;

use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Requests\ResolvesCurrentHousing;
use App\Modules\Settlements\Enums\SettlementStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexSettlementsRequest extends FormRequest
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
            'status' => ['sometimes', 'nullable', Rule::in(array_column(SettlementStatus::cases(), 'value'))],
            'from_member_id' => ['sometimes', 'nullable', 'integer', $member],
            'to_member_id' => ['sometimes', 'nullable', 'integer', $member],
            'from' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'to' => ['sometimes', 'nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['sometimes', 'nullable', Rule::in(['paid_at', 'created_at'])],
            'per_page' => ['sometimes', 'nullable'],
            'page' => ['sometimes', 'nullable', 'integer'],
        ];
    }
}
