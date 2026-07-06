<?php

namespace App\Http\Requests\Hackathon;

use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use Illuminate\Foundation\Http\FormRequest;

class CreateMilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var Hackathon $hackathon */
        $hackathon = $this->route('hackathon');

        return $this->user()->can('create', [HackathonMilestone::class, $hackathon]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ];
    }
}
