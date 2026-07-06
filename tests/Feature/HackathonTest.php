<?php

use App\Models\Hackathon;
use App\Models\Idea;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

// ── Index ─────────────────────────────────────────────────────────────────────

test('hackathons index renders for authenticated user', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('hackathons.index'))
        ->assertOk();
});

test('hackathons index only shows hackathons for teams the user belongs to', function () {
    $user = User::factory()->create();
    $myTeam = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $myTeam->id, 'user_id' => $user->id, 'role' => 'owner']);

    $otherTeam = Team::factory()->create();

    $myHackathon = Hackathon::factory()->create(['team_id' => $myTeam->id, 'created_by' => $user->id]);
    Hackathon::factory()->create(['team_id' => $otherTeam->id]);

    $this->actingAs($user)
        ->get(route('hackathons.index'))
        ->assertInertia(fn ($page) => $page
            ->component('hackathons/index')
            ->has('hackathons', 1)
            ->where('hackathons.0.id', $myHackathon->id)
        );
});

// ── Store ─────────────────────────────────────────────────────────────────────

test('team member can create a hackathon for their team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $this->actingAs($user)
        ->post(route('hackathons.store'), [
            'team_id' => $team->id,
            'name' => 'Test Hackathon',
            'mode' => 'online',
        ])
        ->assertRedirect(route('hackathons.index'));

    $this->assertDatabaseHas('hackathons', [
        'team_id' => $team->id,
        'name' => 'Test Hackathon',
        'created_by' => $user->id,
    ]);
});

test('non-member cannot create a hackathon for a team they do not belong to', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create();

    $this->actingAs($user)
        ->post(route('hackathons.store'), [
            'team_id' => $team->id,
            'name' => 'Test Hackathon',
            'mode' => 'online',
        ])
        ->assertForbidden();
});

test('store requires required fields', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $this->actingAs($user)
        ->post(route('hackathons.store'), ['team_id' => $team->id])
        ->assertSessionHasErrors(['name', 'mode']);
});

test('store rejects an idea_id that does not belong to the selected team', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $otherTeam = Team::factory()->create();
    $idea = Idea::factory()->shared($otherTeam)->create();

    $this->actingAs($user)
        ->post(route('hackathons.store'), [
            'team_id' => $team->id,
            'idea_id' => $idea->id,
            'name' => 'Test Hackathon',
            'mode' => 'online',
        ])
        ->assertSessionHasErrors('idea_id');
});

// ── Show ──────────────────────────────────────────────────────────────────────

test('team member can view their team hackathon', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);

    $this->actingAs($user)
        ->get(route('hackathons.show', $hackathon))
        ->assertOk();
});

test('non-member cannot view a hackathon for a team they do not belong to', function () {
    $user = User::factory()->create();
    $hackathon = Hackathon::factory()->create();

    $this->actingAs($user)
        ->get(route('hackathons.show', $hackathon))
        ->assertForbidden();
});

// ── Change Status ─────────────────────────────────────────────────────────────

test('creator can change hackathon status', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);

    $this->actingAs($user)
        ->post(route('hackathons.status', $hackathon), ['status' => 'registered'])
        ->assertRedirect();

    $this->assertDatabaseHas('hackathons', ['id' => $hackathon->id, 'status' => 'registered']);
});

test('team admin can change status of a hackathon they did not create', function () {
    $creator = User::factory()->create();
    $admin = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $admin->id, 'role' => 'admin']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);

    $this->actingAs($admin)
        ->post(route('hackathons.status', $hackathon), ['status' => 'registered'])
        ->assertRedirect();

    $this->assertDatabaseHas('hackathons', ['id' => $hackathon->id, 'status' => 'registered']);
});

test('regular member cannot change status of a hackathon they did not create', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);

    $this->actingAs($member)
        ->post(route('hackathons.status', $hackathon), ['status' => 'registered'])
        ->assertForbidden();
});

// ── Destroy ───────────────────────────────────────────────────────────────────

test('creator can delete their hackathon', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);

    $this->actingAs($user)
        ->delete(route('hackathons.destroy', $hackathon))
        ->assertRedirect(route('hackathons.index'));

    $this->assertDatabaseMissing('hackathons', ['id' => $hackathon->id]);
});

test('regular member cannot delete a hackathon they did not create', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);

    $this->actingAs($member)
        ->delete(route('hackathons.destroy', $hackathon))
        ->assertForbidden();
});
