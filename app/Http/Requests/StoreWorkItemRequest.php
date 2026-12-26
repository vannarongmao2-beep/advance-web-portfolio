<?php

namespace App\Http\Requests;

use App\Enums\Priority;
use App\Enums\WorkItemType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkItemRequest extends FormRequest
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
            'type' => ['required', Rule::enum(WorkItemType::class)],
            'priority' => ['required', Rule::enum(Priority::class)],
            'points' => ['nullable', 'integer', 'min:1', 'max:100'],
            'epic_id' => ['nullable', 'exists:work_items,id'],
            'sprint_id' => ['nullable', 'exists:sprints,id'],
            'assignee_id' => ['nullable', 'exists:users,id'],
        ];
    }
}
