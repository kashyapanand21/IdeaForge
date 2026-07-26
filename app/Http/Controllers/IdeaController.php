<?php

namespace App\Http\Controllers;

use App\Concerns\ExportsCsv;
use App\Events\IdeaStatusChanged;
use App\Http\Requests\Idea\CreateIdeaRequest;
use App\Http\Requests\Idea\UpdateIdeaRequest;
use App\Models\Idea;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdeaController extends Controller
{
    use ExportsCsv;

    public function index(): Response
    {
        $user = auth()->user();

        // privateIdeas() and sharedIdeas() are scopes already on the User model
        // They filter by team_id being null or not null respectively
        $privateIdeas = $user->privateIdeas()->latest()->get();

        $sharedIdeas = $user->sharedIdeas()->with('team')->latest()->get();

        return Inertia::render('ideas/index', [
            'privateIdeas' => $privateIdeas,
            'sharedIdeas' => $sharedIdeas,
        ]);
    }

    public function exportCsv(): StreamedResponse
    {
        $ideas = auth()->user()->ideas()->with('team')->latest()->get();

        $rows = $ideas->map(fn (Idea $idea): array => [
            $idea->title,
            $idea->status,
            $idea->isShared() && $idea->team !== null ? $idea->team->name : 'Private',
            $idea->problem,
            $idea->solution,
            $idea->target_user,
            $idea->biggest_risk,
            $idea->created_at?->toDateString(),
        ]);

        return $this->streamCsv(
            'my-ideas-'.now()->format('Y-m-d').'.csv',
            ['Title', 'Status', 'Visibility', 'Problem', 'Solution', 'Target User', 'Biggest Risk', 'Created At'],
            $rows
        );
    }

    public function create(): Response
    {
        // Pass the user's teams so the form can optionally share on create
        $teams = auth()->user()->teams()->get();

        return Inertia::render('ideas/create', [
            'teams' => $teams,
        ]);
    }

    public function store(CreateIdeaRequest $request): RedirectResponse
    {
        $idea = Idea::create([
            // user_id comes from auth, never from the request
            'user_id' => auth()->id(),
            'title' => $request->title,
            'problem' => $request->problem,
            'solution' => $request->solution,
            'target_user' => $request->target_user,
            'biggest_risk' => $request->biggest_risk,
            // default to raw if status not sent
            'status' => $request->input('status', 'raw'),
        ]);
        Cache::forget("dashboard:user:{$idea->user_id}:ideas-summary");

        return redirect()->route('ideas.show', $idea)
            ->with('status', 'Idea created.');
    }

    public function show(Idea $idea): Response
    {
        // authorize() calls IdeaPolicy::view()
        // if it fails, Laravel returns 403 automatically
        $this->authorize('view', $idea);

        // Load relationships needed by the frontend
        $idea->load(['user', 'team', 'votes', 'comments.user', 'attachments.user']);

        return Inertia::render('ideas/show', [
            'idea' => $idea,
        ]);
    }

    public function edit(Idea $idea): Response
    {
        $this->authorize('update', $idea);

        $teams = auth()->user()->teams()->get();

        return Inertia::render('ideas/edit', [
            'idea' => $idea,
            'teams' => $teams,
        ]);
    }

    public function update(UpdateIdeaRequest $request, Idea $idea): RedirectResponse
    {
        // authorize() is already handled in UpdateIdeaRequest::authorize()
        // but we also call it here explicitly so the Policy is the single
        // source of truth — FormRequest check was just an early gate
        $this->authorize('update', $idea);

        $idea->update($request->validated());
        Cache::forget("dashboard:user:{$idea->user_id}:ideas-summary");

        return redirect()->route('ideas.show', $idea)
            ->with('status', 'Idea updated.');
    }

    public function destroy(Idea $idea): RedirectResponse
    {
        $this->authorize('delete', $idea);

        $idea->delete();
        Cache::forget("dashboard:user:{$idea->user_id}:ideas-summary");

        return redirect()->route('ideas.index')
            ->with('status', 'Idea deleted.');
    }

    public function share(Request $request, Idea $idea): RedirectResponse
    {
        $this->authorize('share', $idea);

        $request->validate([
            'team_id' => ['required', 'integer', 'exists:teams,id'],
        ]);

        /** @var Team $team */
        $team = Team::findOrFail($request->team_id);

        if (! auth()->user()->isMemberOf($team)) {
            return back()->withErrors(['team_id' => 'You are not a member of this team.']);
        }

        $idea->update([
            'team_id' => $team->id,
        ]);
        Cache::forget("dashboard:user:{$idea->user_id}:ideas-summary");

        return redirect()->route('ideas.show', $idea)
            ->with('status', 'Idea shared to team.');
    }

    public function changeStatus(Request $request, Idea $idea): RedirectResponse
    {
        $this->authorize('changeStatus', $idea);

        $request->validate([
            'status' => ['required', 'in:raw,in_discussion,validated,shelved'],
        ]);

        $oldStatus = $idea->status;

        $idea->update(['status' => $request->status]);

        if ($oldStatus !== $idea->status) {
            IdeaStatusChanged::dispatch($idea, $oldStatus, $request->user()->id);
        }
        Cache::forget("dashboard:user:{$idea->user_id}:ideas-summary");

        return back()->with('status', 'Status updated.');
    }

    public function pin(Idea $idea): RedirectResponse
    {
        $this->authorize('pin', $idea);

        // Toggle — if pinned, unpin. If not pinned, pin.
        $idea->update(['is_pinned' => ! $idea->is_pinned]);

        return back()->with('status', $idea->is_pinned ? 'Idea pinned.' : 'Idea unpinned.');
    }
}
