<?php

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;


test('inviting an existing user creates a database notification', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create(); // already has an account
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('teams.invites.store', $team), ['email' => $invitee->email, 'role' => 'member']);

    expect($invitee->fresh()->notifications()->count())->toBe(1);
});

test('inviting a non-existing email sends mail only, no error', function () {
    $owner = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('teams.invites.store', $team), ['email' => 'nobody@example.com', 'role' => 'member'])
        ->assertRedirect();

    // nothing to assert on the DB side — the point is this doesn't throw
});