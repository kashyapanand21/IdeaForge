<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Models\Activity;
use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\Idea;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\Request;

function joinTeam(User $user, Team $team, string $role = 'owner'): void
{
    TeamMember::factory()->create([
        'team_id' => $team->id,
        'user_id' => $user->id,
        'role' => $role,
    ]);
}

test('dashboard renders for authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk();
});

test('overdue hackathon registration deadline is flagged', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $team);

    $hackathon = Hackathon::factory()->create([
        'team_id' => $team->id,
        'status' => 'interested',
        'registration_deadline' => now()->subDay(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('upcomingDeadlines', 1)
            ->where('upcomingDeadlines.0.id', $hackathon->id)
            ->where('upcomingDeadlines.0.is_overdue', true)
        );
});

test('overdue milestone is flagged and non-done milestones without a due date are excluded', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $team);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'status' => 'building']);

    $overdueMilestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'status' => 'pending',
        'due_date' => now()->subDay(),
    ]);

    HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'status' => 'pending',
        'due_date' => null,
    ]);

    HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'status' => 'done',
        'due_date' => now()->subDay(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('upcomingDeadlines', 1)
            ->where('upcomingDeadlines.0.id', $overdueMilestone->id)
            ->where('upcomingDeadlines.0.is_overdue', true)
        );
});

test('upcoming deadlines are merged across hackathons and milestones and sorted by date', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $team);

    $laterHackathon = Hackathon::factory()->create([
        'team_id' => $team->id,
        'status' => 'interested',
        'registration_deadline' => now()->addDays(10),
    ]);

    $soonHackathon = Hackathon::factory()->create(['team_id' => $team->id, 'status' => 'building']);
    $soonestMilestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $soonHackathon->id,
        'status' => 'pending',
        'due_date' => now()->addDays(2),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('upcomingDeadlines', 2)
            ->where('upcomingDeadlines.0.id', $soonestMilestone->id)
            ->where('upcomingDeadlines.1.id', $laterHackathon->id)
        );
});

test('dashboard only shows deadlines for teams the user belongs to', function () {
    $user = User::factory()->create();
    $myTeam = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $myTeam);

    $otherTeam = Team::factory()->create();
    Hackathon::factory()->create([
        'team_id' => $otherTeam->id,
        'status' => 'interested',
        'registration_deadline' => now()->addDay(),
    ]);
    $otherHackathon = Hackathon::factory()->create(['team_id' => $otherTeam->id]);
    HackathonMilestone::factory()->create([
        'hackathon_id' => $otherHackathon->id,
        'status' => 'pending',
        'due_date' => now()->addDay(),
    ]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->has('upcomingDeadlines', 0)
        );
});

test('ideas summary counts personal and team ideas separately by status', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $team);

    Idea::factory()->create(['user_id' => $user->id, 'team_id' => null, 'status' => 'raw']);
    Idea::factory()->create(['user_id' => $user->id, 'team_id' => null, 'status' => 'validated']);
    Idea::factory()->create(['user_id' => $user->id, 'team_id' => $team->id, 'status' => 'in_discussion']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->where('ideasSummary.personal.total', 2)
            ->where('ideasSummary.personal.by_status.raw', 1)
            ->where('ideasSummary.personal.by_status.validated', 1)
            ->where('ideasSummary.team.total', 1)
            ->where('ideasSummary.team.by_status.in_discussion', 1)
        );
});

test('recent activity only includes activity from teams the user belongs to', function () {
    $user = User::factory()->create();
    $myTeam = Team::factory()->create(['owner_id' => $user->id]);
    joinTeam($user, $myTeam);

    $myActivity = Activity::factory()->create([
        'team_id' => $myTeam->id,
        'user_id' => $user->id,
        'type' => 'idea_status_changed',
    ]);

    $otherTeam = Team::factory()->create();
    Activity::factory()->create([
        'team_id' => $otherTeam->id,
        'type' => 'idea_status_changed',
    ]);

    // recentActivity is an Inertia::defer() prop, so it is intentionally
    // absent from the normal full-page response. loadDeferredProps() makes
    // Inertia's testing package perform the real follow-up partial-reload
    // request itself (correct headers, correct version) and lets us assert
    // against that second response's props.
    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page
            ->component('dashboard')
            ->missing('recentActivity')
            ->loadDeferredProps(fn ($reload) => $reload
                ->has('recentActivity', 1)
                ->where('recentActivity.0.id', $myActivity->id)
            )
        );
});
