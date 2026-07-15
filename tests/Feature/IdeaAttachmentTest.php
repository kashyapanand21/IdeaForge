<?php

use App\Models\Idea;
use App\Models\IdeaAttachment;
use App\Models\Team;
use App\Models\TeamMember;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('owner can attach a file to their private idea', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('idea-attachments.store', $idea), [
            'file' => UploadedFile::fake()->create('spec.pdf', 500, 'application/pdf'),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('idea_attachments', [
        'idea_id' => $idea->id,
        'user_id' => $user->id,
        'original_filename' => 'spec.pdf',
    ]);
});

test('team member can attach a file to a shared idea', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);
    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);

    $this->actingAs($member)
        ->post(route('idea-attachments.store', $idea), [
            'file' => UploadedFile::fake()->create('notes.pdf', 500, 'application/pdf'),
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('idea_attachments', [
        'idea_id' => $idea->id,
        'user_id' => $member->id,
    ]);
});

test('outsider cannot attach a file to a shared idea', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);

    $this->actingAs($outsider)
        ->post(route('idea-attachments.store', $idea), [
            'file' => UploadedFile::fake()->create('sneaky.pdf', 500, 'application/pdf'),
        ])
        ->assertForbidden();
});

test('attachment upload rejects disallowed file types', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);

    $this->actingAs($user)
        ->post(route('idea-attachments.store', $idea), [
            'file' => UploadedFile::fake()->create('virus.exe', 500),
        ])
        ->assertSessionHasErrors('file');
});

test('uploader can delete their own attachment', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $idea = Idea::factory()->create(['user_id' => $user->id]);
    $attachment = IdeaAttachment::factory()->create([
        'idea_id' => $idea->id,
        'user_id' => $user->id,
        'path' => 'idea-attachments/1/fake.pdf',
    ]);
    Storage::disk('public')->put($attachment->path, 'fake content');

    $this->actingAs($user)
        ->delete(route('idea-attachments.destroy', $attachment))
        ->assertRedirect();

    $this->assertDatabaseMissing('idea_attachments', ['id' => $attachment->id]);
    Storage::disk('public')->assertMissing($attachment->path);
});

test('idea owner can delete an attachment someone else uploaded', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $member = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $member->id, 'role' => 'member']);
    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);
    $attachment = IdeaAttachment::factory()->create([
        'idea_id' => $idea->id,
        'user_id' => $member->id,
    ]);

    $this->actingAs($owner)
        ->delete(route('idea-attachments.destroy', $attachment))
        ->assertRedirect();

    $this->assertDatabaseMissing('idea_attachments', ['id' => $attachment->id]);
});

test('unrelated team member cannot delete someone else\'s attachment', function () {
    Storage::fake('public');
    $owner = User::factory()->create();
    $uploader = User::factory()->create();
    $bystander = User::factory()->create();
    $team = Team::factory()->create(['owner_id' => $owner->id]);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $owner->id, 'role' => 'owner']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $uploader->id, 'role' => 'member']);
    TeamMember::factory()->create(['team_id' => $team->id, 'user_id' => $bystander->id, 'role' => 'member']);
    $idea = Idea::factory()->shared($team)->create(['user_id' => $owner->id]);
    $attachment = IdeaAttachment::factory()->create([
        'idea_id' => $idea->id,
        'user_id' => $uploader->id,
    ]);

    $this->actingAs($bystander)
        ->delete(route('idea-attachments.destroy', $attachment))
        ->assertForbidden();
});
