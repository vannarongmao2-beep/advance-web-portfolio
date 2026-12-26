<?php

namespace App\Http\Requests;

use App\Enums\Criticality;
use App\Enums\ProjectProfile;
use App\Models\Project;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Project::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'key' => ['required', 'string', 'max:10', 'alpha_num', 'unique:projects,key'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'team_size' => ['required', 'integer', 'min:1', 'max:100'],
            'duration_weeks' => ['required', 'integer', 'min:1', 'max:260'],
            'criticality' => ['required', Rule::enum(Criticality::class)],
            'is_external_customer' => ['nullable', 'boolean'],
            'has_formal_contract' => ['nullable', 'boolean'],
            'profile' => ['nullable', Rule::enum(ProjectProfile::class)],
        ];
    }
}
