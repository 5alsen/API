<?php

namespace App\Modules\Settlements\Requests;

use App\Modules\Members\Models\HousingMember;
use App\Modules\Purchases\Requests\ResolvesCurrentHousing;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSettlementRequest extends FormRequest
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
            'from_member_id' => ['required', 'integer', $member],
            'to_member_id' => ['required', 'integer', $member],
            'amount' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'paid_at' => ['required', 'date', 'before_or_equal:now'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
