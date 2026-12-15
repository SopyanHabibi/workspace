<?php

use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ai.provider' => 'gemini',
        'services.gemini.key' => 'test-key',
    ]);
});

function fakeGemini(array $tasks): void
{
    $plan = [
        'project' => ['name' => 'Website', 'description' => 'Deskripsi'],
        'stages' => [['name' => 'Perencanaan', 'tasks' => $tasks]],
    ];

    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => json_encode($plan)]]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => ['promptTokenCount' => 100, 'candidatesTokenCount' => 200],
        ]),
    ]);
}

it('saves an AI plan for review without creating a project', function () {
    fakeGemini([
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
    fakeGemini([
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

it('shows a friendly error when the free quota is exhausted', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            ['error' => ['status' => 'RESOURCE_EXHAUSTED']],
            429,
        ),
    ]);

    $user = User::factory()->create();
    $item = WorkItem::create(['user_id' => $user->id, 'title' => 'Website']);

    $this->actingAs($user)
        ->post(route('inbox.ai-plan', $item))
        ->assertSessionHasErrors('plan');

    expect($item->fresh()->status)->toBe('draft');
});

it('reports a clear error when the API key is missing', function () {
    config(['services.gemini.key' => null]);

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