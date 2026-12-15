<?php

use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Support\Facades\Http;

function fakeAiResponse(array $tasks): void
{
    Http::fake([
        'api.anthropic.com/*' => Http::response([
            'content' => [[
                'type' => 'tool_use',
                'id' => 'toolu_test',
                'name' => 'propose_plan',
                'input' => [
                    'project' => ['name' => 'Website', 'description' => 'Deskripsi'],
                    'stages' => [['name' => 'Perencanaan', 'tasks' => $tasks]],
                ],
            ]],
            'usage' => ['input_tokens' => 100, 'output_tokens' => 200],
        ]),
    ]);
}

it('saves an AI plan for review without creating a project', function () {
    config(['services.anthropic.key' => 'test-key']);

    fakeAiResponse([
        ['key' => 't1', 'title' => 'Tentukan kebutuhan', 'importance' => 3, 'due_date' => '2026-12-30', 'depends_on' => []],
        ['key' => 't2', 'title' => 'Buat desain', 'importance' => 2, 'due_date' => '', 'depends_on' => ['t1']],
    ]);

    $user = User::factory()->create();
    $item = WorkItem::create(['user_id' => $user->id, 'title' => 'Website', 'brief' => 'Buat website sederhana']);

    $this->actingAs($user)
        ->post(route('inbox.ai-plan', $item))
        ->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->status)->toBe('planned')
        ->and($item->project_id)->toBeNull()
        ->and($item->plan['stages'][0]['tasks'])->toHaveCount(2)
        ->and($item->plan['stages'][0]['tasks'][1]['due_date'])->toBeNull();
});

it('rejects AI plans that contain circular dependencies', function () {
    config(['services.anthropic.key' => 'test-key']);

    fakeAiResponse([
        ['key' => 't1', 'title' => 'A', 'importance' => 2, 'due_date' => '', 'depends_on' => ['t2']],
        ['key' => 't2', 'title' => 'B', 'importance' => 2, 'due_date' => '', 'depends_on' => ['t1']],
    ]);

    $user = User::factory()->create();
    $item = WorkItem::create(['user_id' => $user->id, 'title' => 'Website']);

    $this->actingAs($user)
        ->post(route('inbox.ai-plan', $item))
        ->assertSessionHasErrors('plan');

    expect($item->fresh()->status)->toBe('draft')
        ->and($item->fresh()->plan)->toBeNull();
});

it('reports a clear error when the API key is missing', function () {
    config(['services.anthropic.key' => null]);

    $user = User::factory()->create();
    $item = WorkItem::create(['user_id' => $user->id, 'title' => 'Website']);

    $this->actingAs($user)
        ->post(route('inbox.ai-plan', $item))
        ->assertSessionHasErrors('plan');
});

it('forbids AI planning for another user\'s work item', function () {
    Http::fake();

    $owner = User::factory()->create();
    $item = WorkItem::create(['user_id' => $owner->id, 'title' => 'Rahasia']);

    $this->actingAs(User::factory()->create())
        ->post(route('inbox.ai-plan', $item))
        ->assertForbidden();

    Http::assertNothingSent();
});