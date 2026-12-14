<?php

use App\Models\User;
use App\Support\TaskPriority;

function twoTasks(User $user): array
{
    $project = $user->workspaces()->create(['name' => 'WS'])
        ->projects()->create(['name' => 'P']);

    $a = $project->tasks()->create(['title' => 'A', 'importance' => 2]);
    $b = $project->tasks()->create(['title' => 'B', 'importance' => 2]);

    return [$a, $b];
}

it('rejects circular dependencies', function () {
    $user = User::factory()->create();
    [$a, $b] = twoTasks($user);
    $b->dependencies()->attach($a->id); // B menunggu A

    $this->actingAs($user)
        ->post(route('tasks.dependencies.store', $a), ['depends_on_task_id' => $b->id])
        ->assertSessionHasErrors('depends_on_task_id');
});

it('blocks completing a task until its dependency is done', function () {
    $user = User::factory()->create();
    [$a, $b] = twoTasks($user);
    $b->dependencies()->attach($a->id);

    $this->actingAs($user)
        ->patch(route('tasks.update', $b), ['status' => 'done'])
        ->assertSessionHasErrors('status');

    expect($b->fresh()->status)->toBe('todo');

    $a->update(['status' => 'done']);

    $this->actingAs($user)
        ->patch(route('tasks.update', $b), ['status' => 'done'])
        ->assertSessionHasNoErrors();

    expect($b->fresh()->status)->toBe('done');
});

it('marks blocked tasks in the priority engine', function () {
    $user = User::factory()->create();
    [$a, $b] = twoTasks($user);
    $b->dependencies()->attach($a->id);

    expect(TaskPriority::level($b->fresh()))->toBe('blocked')
        ->and(TaskPriority::score($b->fresh()))->toBe(0.0);

    $a->update(['status' => 'done']);

    expect(TaskPriority::level($b->fresh()))->not->toBe('blocked');
});

it('forbids changing another user\'s task dependencies', function () {
    $owner = User::factory()->create();
    [$a, $b] = twoTasks($owner);

    $this->actingAs(User::factory()->create())
        ->post(route('tasks.dependencies.store', $b), ['depends_on_task_id' => $a->id])
        ->assertForbidden();
});