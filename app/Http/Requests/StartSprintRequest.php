<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartSprintRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'capacity_points' => ['nullable', 'integer', 'min:1', 'max:500'],
            'over_capacity_note' => ['nullable', 'string', 'max:500'],
        ];
    }
}
