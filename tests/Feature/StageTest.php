<?php

use App\Models\User;

it('keeps tasks when a stage is deleted', function () {
    $user = User::factory()->create();
    $project = $user->workspaces()->create(['name' => 'WS'])
        ->projects()->create(['name' => 'P']);
    $stage = $project->stages()->create(['name' => 'Design', 'position' => 0]);
    $task = $project->tasks()->create(['title' => 'T', 'importance' => 2, 'stage_id' => $stage->id]);

    $this->actingAs($user)->delete(route('stages.destroy', $stage))->assertRedirect();

    expect($task->fresh()->stage_id)->toBeNull()
        ->and($project->stages()->count())->toBe(0);
});

it('forbids deleting another user\'s stage', function () {
    $owner = User::factory()->create();
    $project = $owner->workspaces()->create(['name' => 'WS'])
        ->projects()->create(['name' => 'P']);
    $stage = $project->stages()->create(['name' => 'Design', 'position' => 0]);

    $this->actingAs(User::factory()->create())
        ->delete(route('stages.destroy', $stage))
        ->assertForbidden();
});