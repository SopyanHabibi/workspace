<?php

use App\Models\AiMessage;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ai.provider' => 'gemini',
        'services.gemini.key' => 'test-key',
    ]);
});

function fakeChatReply(string $text): void
{
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [[
                'content' => ['parts' => [['text' => $text]]],
                'finishReason' => 'STOP',
            ]],
            'usageMetadata' => ['promptTokenCount' => 50, 'candidatesTokenCount' => 20],
        ]),
    ]);
}

function userProject(User $user)
{
    return $user->workspaces()->create(['name' => 'WS'])
        ->projects()->create(['name' => 'Laporan Riset']);
}

it('stores the user message and the assistant reply', function () {
    fakeChatReply('Mulai dari bab pendahuluan.');

    $user = User::factory()->create();
    $project = userProject($user);
    $task = $project->tasks()->create(['title' => 'Tulis Bab 1', 'importance' => 2]);

    $this->actingAs($user)
        ->post(route('projects.assistant.store', $project), ['message' => 'Mulai dari mana?', 'task_id' => $task->id])
        ->assertSessionHasNoErrors();

    $messages = AiMessage::where('project_id', $project->id)->orderBy('id')->get();

    expect($messages)->toHaveCount(2)
        ->and($messages[0]->role)->toBe('user')
        ->and($messages[1]->role)->toBe('assistant')
        ->and($messages[1]->content)->toBe('Mulai dari bab pendahuluan.');

    // Konteks project ikut terkirim ke AI
    Http::assertSent(fn ($request) => str_contains(json_encode($request->data()), 'Tulis Bab 1'));
});

it('does not store anything when the AI call fails', function () {
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429),
    ]);

    $user = User::factory()->create();
    $project = userProject($user);

    $this->actingAs($user)
        ->post(route('projects.assistant.store', $project), ['message' => 'Halo'])
        ->assertSessionHasErrors('message');

    expect(AiMessage::count())->toBe(0);
});

it('clears only the conversation of the current user', function () {
    $user = User::factory()->create();
    $project = userProject($user);

    AiMessage::create(['user_id' => $user->id, 'project_id' => $project->id, 'role' => 'user', 'content' => 'a']);

    $this->actingAs($user)
        ->delete(route('projects.assistant.destroy', $project))
        ->assertRedirect();

    expect(AiMessage::count())->toBe(0);
});

it('forbids chatting about another user\'s project', function () {
    Http::fake();

    $owner = User::factory()->create();
    $project = userProject($owner);

    $this->actingAs(User::factory()->create())
        ->post(route('projects.assistant.store', $project), ['message' => 'Halo'])
        ->assertForbidden();

    Http::assertNothingSent();
});