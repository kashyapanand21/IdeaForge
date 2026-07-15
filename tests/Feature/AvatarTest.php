<?php

use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

// ── User avatar ───────────────────────────────────────────────────────────────

test('user can upload an avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('avatar.jpg')->size(100),
        ])
        ->assertRedirect();

    $user->refresh();

    expect($user->getRawOriginal('avatar'))->not->toBeNull();
    expect($user->avatar)->toContain('/storage/avatars/');
    Storage::disk('public')->assertExists($user->getRawOriginal('avatar'));
});

test('uploading a new avatar deletes the old file', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->image('first.jpg')->size(100),
    ]);
    $firstPath = $user->refresh()->getRawOriginal('avatar');

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->image('second.jpg')->size(100),
    ]);

    Storage::disk('public')->assertMissing($firstPath);
});

test('user can remove their avatar', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('profile.avatar.update'), [
        'avatar' => UploadedFile::fake()->image('avatar.jpg')->size(100),
    ]);
    $path = $user->refresh()->getRawOriginal('avatar');

    $this->actingAs($user)
        ->delete(route('profile.avatar.destroy'))
        ->assertRedirect();

    expect($user->refresh()->getRawOriginal('avatar'))->toBeNull();
    Storage::disk('public')->assertMissing($path);
});

test('avatar upload rejects files over 800kb', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('avatar.jpg')->size(801),
        ])
        ->assertSessionHasErrors('avatar');
});

test('avatar upload rejects non-image files', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('doc.pdf', 100),
        ])
        ->assertSessionHasErrors('avatar');
});

// ── Team avatar ───────────────────────────────────────────────────────────────

test('team owner can upload a team avatar', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);

    $this->actingAs($owner)
        ->post(route('teams.avatar.update', $team), [
            'avatar' => UploadedFile::fake()->image('team.jpg')->size(100),
        ])
        ->assertRedirect();

    expect($team->refresh()->avatar)->toContain('/storage/team-avatars/');
});

test('regular team member cannot upload a team avatar', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);

    $this->actingAs($member)
        ->post(route('teams.avatar.update', $team), [
            'avatar' => UploadedFile::fake()->image('team.jpg')->size(100),
        ])
        ->assertForbidden();
});

test('team admin can remove a team avatar', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $admin = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $admin->id, 'role' => 'admin']);

    $this->actingAs($owner)->post(route('teams.avatar.update', $team), [
        'avatar' => UploadedFile::fake()->image('team.jpg')->size(100),
    ]);

    $this->actingAs($admin)
        ->delete(route('teams.avatar.destroy', $team))
        ->assertRedirect();

    expect($team->refresh()->getRawOriginal('avatar'))->toBeNull();
});
