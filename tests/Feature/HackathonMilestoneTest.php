<?php

use App\Models\Hackathon;
use App\Models\HackathonMilestone;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

// ── Store ─────────────────────────────────────────────────────────────────────

test('team member with manage rights can add a milestone', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);

    $this->actingAs($user)
        ->post(route('hackathon-milestones.store', $hackathon), [
            'title' => 'Build the API',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('hackathon_milestones', [
        'hackathon_id' => $hackathon->id,
        'title' => 'Build the API',
        'status' => 'pending',
    ]);
});

test('regular member without manage rights cannot add a milestone', function () {
    $creator = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);

    $this->actingAs($member)
        ->post(route('hackathon-milestones.store', $hackathon), [
            'title' => 'Build the API',
        ])
        ->assertForbidden();
});

// ── Update ────────────────────────────────────────────────────────────────────

test('hackathon creator can update a milestone', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);
    $milestone = HackathonMilestone::factory()->create(['hackathon_id' => $hackathon->id]);

    $this->actingAs($user)
        ->patch(route('hackathon-milestones.update', $milestone), [
            'title' => 'Updated title',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('hackathon_milestones', [
        'id' => $milestone->id,
        'title' => 'Updated title',
    ]);
});

test('assignee alone cannot update milestone title, only mark it done', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $assignee->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    $milestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'assigned_to' => $assignee->id,
    ]);

    $this->actingAs($assignee)
        ->patch(route('hackathon-milestones.update', $milestone), [
            'title' => 'Hijacked title',
        ])
        ->assertForbidden();
});

// ── Mark Done ─────────────────────────────────────────────────────────────────

test('assignee can mark their own milestone done', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $assignee->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    $milestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'assigned_to' => $assignee->id,
    ]);

    $this->actingAs($assignee)
        ->post(route('hackathon-milestones.mark-done', $milestone))
        ->assertRedirect();

    $milestone->refresh();

    expect($milestone->status)->toBe('done');
    expect($milestone->completed_at)->not->toBeNull();
});

test('unrelated team member cannot mark someone else milestone done', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $bystander = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $assignee->id, 'role' => 'member']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $bystander->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    $milestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'assigned_to' => $assignee->id,
    ]);

    $this->actingAs($bystander)
        ->post(route('hackathon-milestones.mark-done', $milestone))
        ->assertForbidden();
});

// ── Destroy ───────────────────────────────────────────────────────────────────

test('hackathon creator can delete a milestone', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $user->id]);
    $milestone = HackathonMilestone::factory()->create(['hackathon_id' => $hackathon->id]);

    $this->actingAs($user)
        ->delete(route('hackathon-milestones.destroy', $milestone))
        ->assertRedirect();

    $this->assertDatabaseMissing('hackathon_milestones', ['id' => $milestone->id]);
});

test('assignee cannot delete a milestone', function () {
    $creator = User::factory()->create();
    $assignee = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $creator->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $creator->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $assignee->id, 'role' => 'member']);

    $hackathon = Hackathon::factory()->create(['team_id' => $team->id, 'created_by' => $creator->id]);
    $milestone = HackathonMilestone::factory()->create([
        'hackathon_id' => $hackathon->id,
        'assigned_to' => $assignee->id,
    ]);

    $this->actingAs($assignee)
        ->delete(route('hackathon-milestones.destroy', $milestone))
        ->assertForbidden();
});
