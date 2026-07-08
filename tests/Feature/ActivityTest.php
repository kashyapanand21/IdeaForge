<?php

use App\Events\IdeaStatusChanged;
use App\Events\TeamMemberJoined;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Idea;
use App\Models\IdeaVote;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;

// ── Idea status changed ────────────────────────────────────────────────────────

test('changing status of a shared idea logs an activity', function () {
    $user = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $user->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $user->id, 'role' => 'owner']);

    $idea = Idea::factory()->shared($team)->create(['user_id' => $user->id, 'status' => 'raw']);

    $this->actingAs($user)
        ->post(route('ideas.status', $idea), ['status' => 'in_discussion']);

    $this->assertDatabaseHas('activities', [
        'team_id' => $team->id,
        'user_id' => $user->id,
        'type' => 'idea_status_changed',
        'subject_type' => Idea::class,
        'subject_id' => $idea->id,
    ]);

    $activity = Activity::where('type', 'idea_status_changed')->first();

    expect($activity->data)->toMatchArray([
        'idea_title' => $idea->title,
        'old_status' => 'raw',
        'new_status' => 'in_discussion',
    ]);
});

test('changing status of a private idea does not log an activity', function () {
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id, 'status' => 'raw']);

    $this->actingAs($user)
        ->post(route('ideas.status', $idea), ['status' => 'in_discussion']);

    $this->assertDatabaseCount('activities', 0);
});

// ── Comment posted ──────────────────────────────────────────────────────────────

test('posting a top-level comment on a shared idea logs an activity', function () {
    $owner = User::factory()->create();
    $commenter = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $commenter->id, 'role' => 'member']);

    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);

    $this->actingAs($commenter)
        ->post(route('comments.store', $idea), ['body' => 'Nice idea']);

    $comment = Comment::first();

    $this->assertDatabaseHas('activities', [
        'team_id' => $team->id,
        'user_id' => $commenter->id,
        'type' => 'comment_posted',
        'subject_type' => Comment::class,
        'subject_id' => $comment->id,
    ]);

    $activity = Activity::where('type', 'comment_posted')->first();

    expect($activity->data['is_reply'])->toBeFalse();
});

test('replying to a comment logs an activity marked as a reply', function () {
    $owner = User::factory()->create();
    $replier = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $replier->id, 'role' => 'member']);

    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);
    $comment = Comment::factory()->create(['idea_id' => $idea->id, 'user_id' => $owner->id]);

    $this->actingAs($replier)
        ->post(route('comments.reply', $comment), ['body' => 'I agree']);

    $activity = Activity::where('type', 'comment_posted')->where('user_id', $replier->id)->first();

    expect($activity->data['is_reply'])->toBeTrue();
});

test('commenting on a private idea does not log an activity', function () {
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('comments.store', $idea), ['body' => 'Note to self']);

    $this->assertDatabaseCount('activities', 0);
});

// ── Idea voted ───────────────────────────────────────────────────────────────────

test('voting on a shared idea logs an activity', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $voter->id, 'role' => 'member']);

    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);

    $this->actingAs($voter)
        ->post(route('ideas.vote', $idea), ['vote' => 'up']);

    $vote = IdeaVote::first();

    $this->assertDatabaseHas('activities', [
        'team_id' => $team->id,
        'user_id' => $voter->id,
        'type' => 'idea_voted',
        'subject_type' => IdeaVote::class,
        'subject_id' => $vote->id,
    ]);

    $activity = Activity::where('type', 'idea_voted')->first();

    expect($activity->data['direction'])->toBe('up');
});

test('toggling a vote off does not log a second activity', function () {
    $owner = User::factory()->create();
    $voter = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $voter->id, 'role' => 'member']);

    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);

    $this->actingAs($voter)->post(route('ideas.vote', $idea), ['vote' => 'up']);
    $this->actingAs($voter)->post(route('ideas.vote', $idea), ['vote' => 'up']);

    $this->assertDatabaseCount('activities', 1);
});

test('voting on a private idea does not log an activity', function () {
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('ideas.vote', $idea), ['vote' => 'up']);

    $this->assertDatabaseCount('activities', 0);
});

// ── Team member joined ──────────────────────────────────────────────────────────

test('accepting a team invite logs an activity', function () {
    $owner = User::factory()->create();
    $invitee = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);

    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);

    $invite = \App\Models\TeamInvite::factory()->create([
        'team_id' => $team->id,
        'email' => $invitee->email,
        'status' => 'pending',
    ]);

    $this->actingAs($invitee)
        ->post(route('invites.accept', $invite->token));

    $this->assertDatabaseHas('activities', [
        'team_id' => $team->id,
        'user_id' => $invitee->id,
        'type' => 'team_member_joined',
    ]);

    $activity = Activity::where('type', 'team_member_joined')->first();

    expect($activity->data['user_name'])->toBe($invitee->name);
});