<?php

namespace App\Http\Controllers;

use App\Http\Requests\Hackathon\CreateMilestoneRequest;
use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class HackathonMilestoneController extends Controller
{
    public function store(CreateMilestoneRequest $request, Hackathon $hackathon): RedirectResponse
    {
        $hackathon->milestones()->create([
            ...$request->validated(),
            'status' => 'pending',
        ]);
        Cache::forget("dashboard:team:{$hackathon->team_id}:deadlines");

        return back()->with('status', 'Milestone added.');
    }

    public function update(Request $request, HackathonMilestone $milestone): RedirectResponse
    {
        $this->authorize('update', $milestone);

        $validated = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        $milestone->update($validated);
        Cache::forget("dashboard:team:{$milestone->hackathon->team_id}:deadlines");

        return back()->with('status', 'Milestone updated.');
    }

    public function markDone(HackathonMilestone $milestone): RedirectResponse
    {
        $this->authorize('markDone', $milestone);

        $milestone->markAsDone();
        Cache::forget("dashboard:team:{$milestone->hackathon->team_id}:deadlines");

        return back()->with('status', 'Milestone marked done.');
    }

    public function destroy(HackathonMilestone $milestone): RedirectResponse
    {
        $this->authorize('delete', $milestone);

        $milestone->delete();
        Cache::forget("dashboard:team:{$milestone->hackathon->team_id}:deadlines");

        return back()->with('status', 'Milestone deleted.');
    }
}
