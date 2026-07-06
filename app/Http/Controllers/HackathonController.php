<?php

namespace App\Http\Controllers;

use App\Http\Requests\Hackathon\CreateHackathonRequest;
use App\Models\Hackathon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HackathonController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        // A hackathon has no "private" state like Idea does — visibility is
        // purely "am I on the team this hackathon belongs to."
        $teamIds = $user->teams()->pluck('teams.id');

        $hackathons = Hackathon::whereIn('team_id', $teamIds)
            ->with(['team', 'idea', 'milestones'])
            ->latest()
            ->get()
            ->map(function (Hackathon $hackathon) {
                $total = $hackathon->milestones->count();
                $done = $hackathon->milestones->where('status', 'done')->count();

                // Computed, not stored — matches how the mock's `progress` field
                // was really just a derived percentage, never a DB column.
                $hackathon->progress = $total > 0
                    ? (int) round(($done / $total) * 100)
                    : null;

                return $hackathon;
            });

        return Inertia::render('hackathons/index', [
            'hackathons' => $hackathons,
        ]);
    }

    public function store(CreateHackathonRequest $request): RedirectResponse
    {
        $hackathon = Hackathon::create([
            ...$request->validated(),
            'created_by' => auth()->id(),
        ]);

        return redirect()->route('hackathons.index')
            ->with('status', 'Hackathon added.');
    }

    public function show(Hackathon $hackathon): Response
    {
        $this->authorize('view', $hackathon);

        $hackathon->load(['team', 'idea', 'createdBy', 'milestones.assignedTo']);

        return Inertia::render('hackathons/show', [
            'hackathon' => $hackathon,
        ]);
    }

    public function changeStatus(Request $request, Hackathon $hackathon): RedirectResponse
    {
        $this->authorize('update', $hackathon);

        $request->validate([
            'status' => ['required', 'in:interested,registered,building,submitted,results'],
        ]);

        $hackathon->update(['status' => $request->status]);

        return back()->with('status', 'Status updated.');
    }

    public function destroy(Hackathon $hackathon): RedirectResponse
    {
        $this->authorize('delete', $hackathon);

        $hackathon->delete();

        return redirect()->route('hackathons.index')
            ->with('status', 'Hackathon deleted.');
    }
}