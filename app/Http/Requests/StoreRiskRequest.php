<?php

namespace App\Http\Requests;

use App\Enums\RiskStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRiskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'probability' => ['required', 'integer', 'min:1', 'max:5'],
            'impact' => ['required', 'integer', 'min:1', 'max:5'],
            'mitigation' => ['nullable', 'string', 'max:1000'],
            'owner_id' => ['nullable', 'exists:users,id'],
            'status' => ['nullable', Rule::enum(RiskStatus::class)],
        ];
    }
}
