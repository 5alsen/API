<?php

namespace App\Modules\Members\Requests;

use App\Modules\Members\Models\HousingMember;
use App\Shared\Enums\HousingRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class UpdateMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('username')) {
            $this->merge([
                'username' => Str::lower(trim((string) $this->input('username'))),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $member = HousingMember::query()->find($this->route('member'));

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'username' => [
                'sometimes',
                'string',
                'min:3',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($member?->user_id),
            ],
            'display_name' => ['sometimes', 'string', 'max:255'],
            'role' => ['sometimes', Rule::enum(HousingRole::class)],
            'is_active' => ['sometimes', 'boolean'],
            'password' => ['sometimes', 'string', 'min:8', 'max:255'],
        ];
    }
}
