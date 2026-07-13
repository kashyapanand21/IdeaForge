<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\Idea;
use App\Models\User;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $user = auth()->user();

        $teamIds = $user->teams()->pluck('teams.id');

        return Inertia::render('dashboard', [
            'upcomingDeadlines' => $this->upcomingDeadlines($teamIds),
            'ideasSummary' => $this->ideasSummary($user, $teamIds),
            'recentActivity' => Inertia::defer(fn () => $this->recentActivity($teamIds)),
            'notificationsPreview' => Inertia::defer(fn () => $this->notificationsPreview($user)),
        ]);
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return Collection<int, array<string, mixed>>
     */
    private function upcomingDeadlines(Collection $teamIds): Collection
    {
        return $teamIds
            ->flatMap(fn (int $teamId) => Cache::remember(
                "dashboard:team:{$teamId}:deadlines",
                now()->addMinutes(15),
                fn () => $this->fetchDeadlinesForTeam($teamId)
            ))
            ->sortBy('date')
            ->values()
            ->take(10);
    }

    /** @return array<int, array<string, mixed>> */
    private function fetchDeadlinesForTeam(int $teamId): array
    {
        $hackathonDeadlines = Hackathon::where('team_id', $teamId)
            ->where('status', 'interested')
            ->whereNotNull('registration_deadline')
            ->with('team')
            ->get()
            ->map(fn (Hackathon $hackathon) => $this->serializeHackathonDeadline($hackathon));

        $milestoneDeadlines = HackathonMilestone::whereHas(
            'hackathon',
            fn ($query) => $query->where('team_id', $teamId)
        )
            ->whereNotNull('due_date')
            ->where('status', '!=', 'done')
            ->with('hackathon.team')
            ->get()
            ->map(fn (HackathonMilestone $milestone) => $this->serializeMilestoneDeadline($milestone));

        return $hackathonDeadlines->concat($milestoneDeadlines)->all();
    }

    /** @return array<string, mixed> */
    private function serializeHackathonDeadline(Hackathon $hackathon): array
    {
        return [
            'type' => 'hackathon',
            'id' => $hackathon->id,
            'title' => $hackathon->name,
            'team_name' => $hackathon->team->name,
            'date' => $hackathon->registration_deadline->toISOString(),
            'is_overdue' => $hackathon->registration_deadline->isPast(),
            'url' => route('hackathons.show', $hackathon),
        ];
    }

    /** @return array<string, mixed> */
    private function serializeMilestoneDeadline(HackathonMilestone $milestone): array
    {
        return [
            'type' => 'milestone',
            'id' => $milestone->id,
            'title' => $milestone->title,
            'team_name' => $milestone->hackathon->team->name,
            'date' => $milestone->due_date->toISOString(),
            'is_overdue' => $milestone->isOverdue(),
            'url' => route('hackathons.show', $milestone->hackathon),
        ];
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return array<string, mixed>
     */
    private function ideasSummary(User $user, Collection $teamIds): array
    {
        return Cache::remember(
            "dashboard:user:{$user->id}:ideas-summary",
            now()->addMinutes(15),
            function () use ($user, $teamIds): array {
                $statuses = ['raw', 'in_discussion', 'validated', 'shelved'];

                /**
                 * @param  Builder<Idea>|HasMany<Idea, User>  $query
                 * @return Collection<string, int>
                 */
                $countByStatus = fn (Builder|HasMany $query): Collection => collect($statuses)
                    ->mapWithKeys(fn (string $status): array => [
                        $status => (clone $query)->where('status', $status)->count(),
                    ]);

                $personalQuery = $user->privateIdeas();
                $teamQuery = Idea::whereIn('team_id', $teamIds);

                return [
                    'personal' => [
                        'total' => (clone $personalQuery)->count(),
                        'by_status' => $countByStatus($personalQuery),
                    ],
                    'team' => [
                        'total' => (clone $teamQuery)->count(),
                        'by_status' => $countByStatus($teamQuery),
                    ],
                ];
            }
        );
    }

    /**
     * @param  Collection<int, int>  $teamIds
     * @return Collection<int, array<string, mixed>>
     */
    private function recentActivity(Collection $teamIds): Collection
    {
        return $teamIds
            ->flatMap(fn (int $teamId) => Cache::remember(
                "dashboard:team:{$teamId}:activity",
                now()->addMinutes(15),
                fn () => Activity::where('team_id', $teamId)
                    ->latest()
                    ->take(8)
                    ->with('user')
                    ->get()
                    ->map(fn (Activity $activity) => $this->serializeActivity($activity))
                    ->all()
            ))
            ->sortByDesc('created_at')
            ->values()
            ->take(8);
    }

    /** @return array<string, mixed> */
    private function serializeActivity(Activity $activity): array
    {
        return [
            'id' => $activity->id,
            'type' => $activity->type,
            'user_name' => $activity->user->name,
            'data' => $activity->data,
            'created_at' => $activity->created_at?->toISOString(),
        ];
    }

    /** @return Collection<int, array<string, mixed>> */
    private function notificationsPreview(User $user): Collection
    {
        return $user->unreadNotifications()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn (DatabaseNotification $notification) => $this->serializeNotification($notification));
    }

    /** @return array<string, mixed> */
    private function serializeNotification(DatabaseNotification $notification): array
    {
        return [
            'id' => $notification->id,
            'type' => class_basename($notification->type),
            'data' => $notification->data,
            'created_at' => $notification->created_at->toISOString(),
        ];
    }
}
