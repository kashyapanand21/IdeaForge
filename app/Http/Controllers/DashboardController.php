<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\Idea;
use Illuminate\Support\Collection;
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
            'recentActivity' => $this->recentActivity($teamIds),
            'notificationsPreview' => $this->notificationsPreview($user),
        ]);
    }

    private function upcomingDeadlines(Collection $teamIds): Collection
    {
        $hackathonDeadlines = Hackathon::whereIn('team_id', $teamIds)
            ->where('status', 'interested')
            ->whereNotNull('registration_deadline')
            ->with('team')
            ->get()
            ->map(fn (Hackathon $hackathon) => [
                'type' => 'hackathon',
                'id' => $hackathon->id,
                'title' => $hackathon->name,
                'team_name' => $hackathon->team->name,
                'date' => $hackathon->registration_deadline,
                'is_overdue' => $hackathon->registration_deadline->isPast(),
                'url' => route('hackathons.show', $hackathon),
            ]);

        $milestoneDeadlines = HackathonMilestone::whereHas(
            'hackathon',
            fn ($query) => $query->whereIn('team_id', $teamIds)
        )
            ->whereNotNull('due_date')
            ->where('status', '!=', 'done')
            ->with('hackathon.team')
            ->get()
            ->map(fn (HackathonMilestone $milestone) => [
                'type' => 'milestone',
                'id' => $milestone->id,
                'title' => $milestone->title,
                'team_name' => $milestone->hackathon->team->name,
                'date' => $milestone->due_date,
                'is_overdue' => $milestone->isOverdue(),
                'url' => route('hackathons.show', $milestone->hackathon),
            ]);

        return $hackathonDeadlines
            ->concat($milestoneDeadlines)
            ->sortBy('date')
            ->values()
            ->take(10);
    }

    private function ideasSummary($user, Collection $teamIds): array
    {
        $statuses = ['raw', 'in_discussion', 'validated', 'shelved'];

        $countByStatus = fn ($query) => collect($statuses)
            ->mapWithKeys(fn (string $status) => [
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

    private function recentActivity(Collection $teamIds): Collection
    {
        return Activity::whereIn('team_id', $teamIds)
            ->latest()
            ->take(8)
            ->with('user')
            ->get()
            ->map(fn (Activity $activity) => [
                'id' => $activity->id,
                'type' => $activity->type,
                'user_name' => $activity->user->name,
                'data' => $activity->data,
                'created_at' => $activity->created_at,
            ]);
    }

    private function notificationsPreview($user): Collection
    {
        return $user->unreadNotifications()
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($notification) => [
                'id' => $notification->id,
                'type' => class_basename($notification->type),
                'data' => $notification->data,
                'created_at' => $notification->created_at,
            ]);
    }
}
