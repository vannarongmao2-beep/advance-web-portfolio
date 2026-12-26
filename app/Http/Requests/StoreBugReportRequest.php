<?php

namespace App\Http\Requests;

use App\Enums\BugSeverity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBugReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'severity' => ['required', Rule::enum(BugSeverity::class)],
            'where_found' => ['nullable', 'string', 'max:100'],
            'related_item_id' => ['nullable', 'exists:work_items,id'],
            'steps_to_reproduce' => ['nullable', 'string', 'max:2000'],
            'expected_result' => ['nullable', 'string', 'max:1000'],
            'actual_result' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
