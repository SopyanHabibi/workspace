<?php

use App\Models\User;
use App\Models\WorkItem;
use App\Services\Planning\PlanValidator;

function samplePlan(array $dependsOnB = []): array
{
    return [
        'project' => ['name' => 'Website Sederhana', 'description' => null],
        'stages' => [[
            'name' => 'Perencanaan',
            'tasks' => [
                ['key' => 'a', 'title' => 'Tentukan kebutuhan', 'importance' => 3, 'due_date' => null, 'depends_on' => []],
                ['key' => 'b', 'title' => 'Desain wireframe', 'importance' => 2, 'due_date' => '2026-12-30', 'depends_on' => $dependsOnB],
            ],
        ]],
    ];
}

it('rejects circular dependencies', function () {
    $plan = samplePlan(['a']);
    $plan['stages'][0]['tasks'][0]['depends_on'] = ['b'];

    expect(PlanValidator::problems($plan))->not->toBeEmpty();
});

it('rejects dependencies on unknown tasks', function () {
    expect(PlanValidator::problems(samplePlan(['zzz'])))->not->toBeEmpty();
});

it('accepts a valid plan', function () {
    expect(PlanValidator::problems(samplePlan(['a'])))->toBeEmpty();
});

it('generates a project with stages, tasks, and dependencies', function () {
    $user = User::factory()->create();
    $item = WorkItem::create([
        'user_id' => $user->id,
        'title' => 'Website',
        'status' => 'planned',
        'plan' => samplePlan(['a']),
    ]);

    $this->actingAs($user)->post(route('inbox.generate', $item))->assertRedirect();

    $item->refresh();
    $project = $item->project;

    expect($item->status)->toBe('converted')
        ->and($project->stages)->toHaveCount(1)
        ->and($project->tasks)->toHaveCount(2)
        ->and($project->tasks()->where('title', 'Desain wireframe')->first()->dependencies)->toHaveCount(1);
});

it('forbids generating a project from another user\'s work item', function () {
    $owner = User::factory()->create();
    $item = WorkItem::create([
        'user_id' => $owner->id,
        'title' => 'Rahasia',
        'status' => 'planned',
        'plan' => samplePlan(),
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('inbox.generate', $item))
        ->assertForbidden();
});