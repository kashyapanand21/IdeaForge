<?php

namespace App\Http\Requests\Hackathon;

use App\Models\Hackathon;
use App\Models\Idea;
use App\Models\Team;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CreateHackathonRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Unlike CreateIdeaRequest (any authenticated user can create an idea),
        // creating a hackathon entry requires team membership — the team_id
        // comes from the request, so we resolve it and check the policy here,
        // the same way authorize() normally receives route-bound models.
        $team = Team::find($this->input('team_id'));

        if ($team === null) {
            return false;
        }

        return $this->user()->can('create', [Hackathon::class, $team]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'idea_id' => ['nullable', 'integer', 'exists:ideas,id'],

            'name' => ['required', 'string', 'max:255'],
            'organizer' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'theme' => ['nullable', 'string'],
            'mode' => ['required', Rule::in(['online', 'offline'])],
            'location' => ['nullable', 'string', 'max:255'],
            'team_size' => ['nullable', 'integer', 'min:1'],
            'prize_pool' => ['nullable', 'string', 'max:255'],

            'status' => ['sometimes', Rule::in(['interested', 'registered', 'building', 'submitted', 'results'])],

            'registration_deadline' => ['nullable', 'date'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $ideaId = $this->input('idea_id');

            if ($ideaId === null) {
                return;
            }

            $idea = Idea::find((int) $ideaId);
            $teamId = (int) $this->input('team_id');

            if ($idea === null || (int) $idea->team_id !== $teamId) {
                $validator->errors()->add('idea_id', 'This idea does not belong to the selected team.');
            }
        });
    }
}
