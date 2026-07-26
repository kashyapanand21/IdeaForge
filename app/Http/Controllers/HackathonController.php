<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsCsv;
use App\Http\Requests\Hackathon\CreateHackathonRequest;
use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HackathonController extends Controller
{
    use ExportsCsv;

    public function index(): Response
    {
        $user = auth()->user();

        $teamIds = $user->teams()->pluck('teams.id');

        $hackathons = Hackathon::whereIn('team_id', $teamIds)
            ->with(['team', 'idea', 'milestones'])
            ->latest()
            ->get();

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
        Cache::forget("dashboard:team:{$hackathon->team_id}:deadlines");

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

    public function exportMilestonesCsv(Hackathon $hackathon): StreamedResponse
    {
        $this->authorize('view', $hackathon);

        $hackathon->load('milestones.assignedTo');

        $rows = $hackathon->milestones->map(fn (HackathonMilestone $milestone): array => [
            $milestone->title,
            $milestone->status,
            $milestone->assignedTo?->name ?? 'Unassigned',
            $milestone->due_date?->toDateString(),
            $milestone->completed_at?->toDateString(),
        ]);

        return $this->streamCsv(
            Str::slug($hackathon->name).'-milestones-'.now()->format('Y-m-d').'.csv',
            ['Milestone', 'Status', 'Assigned To', 'Due Date', 'Completed At'],
            $rows
        );
    }

    public function changeStatus(Request $request, Hackathon $hackathon): RedirectResponse
    {
        $this->authorize('update', $hackathon);

        $request->validate([
            'status' => ['required', 'in:interested,registered,building,submitted,results'],
        ]);

        $hackathon->update(['status' => $request->status]);
        Cache::forget("dashboard:team:{$hackathon->team_id}:deadlines");

        return back()->with('status', 'Status updated.');
    }

    public function destroy(Hackathon $hackathon): RedirectResponse
    {
        $this->authorize('delete', $hackathon);

        $hackathon->delete();
        Cache::forget("dashboard:team:{$hackathon->team_id}:deadlines");

        return redirect()->route('hackathons.index')
            ->with('status', 'Hackathon deleted.');
    }
}
