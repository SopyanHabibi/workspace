<?php

use App\Models\TaskDraft;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function focusFixture(User $user): array
{
    $project = $user->workspaces()->create(['name' => 'WS'])->projects()->create(['name' => 'Laporan']);
    $stage = $project->stages()->create(['name' => 'Penulisan', 'position' => 0]);

    $a = $project->tasks()->create(['title' => 'Tulis latar belakang', 'importance' => 2, 'stage_id' => $stage->id]);
    $b = $project->tasks()->create(['title' => 'Susun daftar pustaka', 'importance' => 2, 'stage_id' => $stage->id]);

    return [$project, $a, $b];
}

function readyDraft(User $user, $project, $task, string $content = 'Isi awal'): TaskDraft
{
    return TaskDraft::create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'task_id' => $task->id,
        'status' => 'ready',
        'format' => 'markdown',
        'content' => $content,
    ]);
}

it('lets the owner edit a ready draft through the autosave endpoint', function () {
    $user = User::factory()->create();
    [$project, $a] = focusFixture($user);
    $draft = readyDraft($user, $project, $a);

    $this->actingAs($user)
        ->patchJson(route('drafts.update', $draft), ['content' => '# Judul baru'])
        ->assertOk()
        ->assertJson(['saved' => true]);

    expect($draft->fresh()->content)->toBe('# Judul baru');
});

it('allows a draft to be emptied', function () {
    $user = User::factory()->create();
    [$project, $a] = focusFixture($user);
    $draft = readyDraft($user, $project, $a);

    $this->actingAs($user)
        ->patchJson(route('drafts.update', $draft), ['content' => ''])
        ->assertOk();

    expect($draft->fresh()->content)->toBe('');
});

it('does not allow editing a draft that is still being written', function () {
    $user = User::factory()->create();
    [$project, $a] = focusFixture($user);
    $draft = readyDraft($user, $project, $a);
    $draft->update(['status' => 'generating']);

    $this->actingAs($user)
        ->patchJson(route('drafts.update', $draft), ['content' => 'x'])
        ->assertStatus(422);
});

it('forbids editing another user\'s draft', function () {
    $owner = User::factory()->create();
    [$project, $a] = focusFixture($owner);
    $draft = readyDraft($owner, $project, $a);

    $this->actingAs(User::factory()->create())
        ->patchJson(route('drafts.update', $draft), ['content' => 'x'])
        ->assertForbidden();

    expect($draft->fresh()->content)->toBe('Isi awal');
});

it('creates a ready draft from an assistant reply', function () {
    $user = User::factory()->create();
    [, $a] = focusFixture($user);

    $this->actingAs($user)
        ->post(route('focus.drafts.store', $a), ['content' => "## Rencana\n- Poin 1"])
        ->assertRedirect();

    $draft = TaskDraft::first();

    expect($draft->status)->toBe('ready')
        ->and($draft->task_id)->toBe($a->id)
        ->and($draft->content)->toContain('Rencana');
});

it('forbids creating a draft on another user\'s task', function () {
    $owner = User::factory()->create();
    [, $a] = focusFixture($owner);

    $this->actingAs(User::factory()->create())
        ->post(route('focus.drafts.store', $a), ['content' => 'x'])
        ->assertForbidden();

    expect(TaskDraft::count())->toBe(0);
});

it('sends explorer data to the focus page', function () {
    $user = User::factory()->create();
    [, $a] = focusFixture($user);

    $this->actingAs($user)
        ->get(route('focus.show', $a))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('focus/Show')
            ->where('explorer.project', 'Laporan')
            ->where('task.stage', 'Penulisan')
            ->has('explorer.stages.0.tasks', 2));
});

it('redirects away from a blocked task', function () {
    $user = User::factory()->create();
    [$project, $a, $b] = focusFixture($user);
    $b->dependencies()->attach($a->id);

    $this->actingAs($user)
        ->get(route('focus.show', $b))
        ->assertRedirect(route('projects.show', $project));
});

it('marks a draft as html format once edited through the editor', function () {
    $user = User::factory()->create();
    [$project, $a] = focusFixture($user);
    $draft = readyDraft($user, $project, $a);

    expect($draft->format)->toBe('markdown');

    $this->actingAs($user)->patchJson(route('drafts.update', $draft), ['content' => '<p>Edited</p>']);

    expect($draft->fresh()->format)->toBe('html');
});

it('includes the task activity timeline on the focus page', function () {
    $user = User::factory()->create();
    [, $a] = focusFixture($user);

    $user->activityLogs()->create([
        'action' => 'created',
        'subject_type' => \App\Models\Task::class,
        'subject_id' => $a->id,
        'description' => "Membuat tugas \"{$a->title}\"",
    ]);

    $this->actingAs($user)
        ->get(route('focus.show', $a))
        ->assertInertia(fn ($page) => $page->has('activity', 1));
});