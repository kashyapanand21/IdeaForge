<?php

use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\Idea;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

// ── Ideas export ─────────────────────────────────────────────────────────────

test('user can export their own ideas as csv', function () {
    $user = User::factory()->create();
    Idea::factory()->create(['user_id' => $user->id, 'title' => 'My Great Idea']);

    $response = $this->actingAs($user)->get(route('ideas.export'));

    $response->assertOk();
    $response->assertHeader('content-disposition');

    expect($response->streamedContent())->toContain('My Great Idea');
});

test('csv export only includes the authenticated user\'s own ideas', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    Idea::factory()->create(['user_id' => $user->id, 'title' => 'Mine']);
    Idea::factory()->create(['user_id' => $otherUser->id, 'title' => 'Not Mine']);

    $content = $this->actingAs($user)
        ->get(route('ideas.export'))
        ->streamedContent();

    expect($content)->toContain('Mine');
    expect($content)->not->toContain('Not Mine');
});

test('exported csv includes both private and shared ideas', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    Idea::factory()->create(['user_id' => $user->id, 'title' => 'Private One']);
    Idea::factory()->shared($team)->create(['user_id' => $user->id, 'title' => 'Shared One']);

    $content = $this->actingAs($user)
        ->get(route('ideas.export'))
        ->streamedContent();

    expect($content)->toContain('Private One');
    expect($content)->toContain('Shared One');
});

test('a field starting with an equals sign is neutralized against formula injection', function () {
    $user = User::factory()->create();
    Idea::factory()->create(['user_id' => $user->id, 'title' => '=cmd|"/c calc"!A1']);

    $content = $this->actingAs($user)
        ->get(route('ideas.export'))
        ->streamedContent();

    expect($content)->toContain("'=cmd");
});

// ── Hackathon milestones export ─────────────────────────────────────────────

test('team member can export hackathon milestones as csv', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);
    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);
    HackathonMilestone::factory()->create(['hackathon_id' => $hackathon->id, 'title' => 'Build the API']);

    $response = $this->actingAs($user)->get(route('hackathons.export-milestones', $hackathon));

    $response->assertOk();
    expect($response->streamedContent())->toContain('Build the API');
});

test('non-member cannot export milestones for a hackathon they cannot view', function () {
    $outsider = User::factory()->create();
    $hackathon = Hackathon::factory()->create();

    $this->actingAs($outsider)
        ->get(route('hackathons.export-milestones', $hackathon))
        ->assertForbidden();
});
