<?php

use App\Models\AiMessage;
use App\Models\User;
use App\Services\Ai\ReplyStreamer;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ai.provider' => 'gemini',
        'services.gemini.key' => 'test-key',
    ]);
});

function sseBody(array $texts): string
{
    $events = array_map(fn ($t) => 'data: ' . json_encode([
        'candidates' => [['content' => ['parts' => [['text' => $t]]]]],
    ]) . "\r\n\r\n", $texts);

    $events[] = 'data: ' . json_encode([
        'candidates' => [['content' => ['parts' => [['text' => '']]], 'finishReason' => 'STOP']],
        'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 20],
    ]) . "\r\n\r\n";

    return implode('', $events);
}

it('extracts the reply field from JSON that arrives in small pieces', function () {
    $reply = "Halo \"dunia\"\nBaris dua 😀 é";
    $payload = ['reply' => $reply, 'work_proposal' => ['summary' => '', 'tasks' => []]];

    foreach ([JSON_UNESCAPED_UNICODE, 0] as $flags) { // dengan dan tanpa escape \uXXXX
        $streamer = new ReplyStreamer();
        $out = '';

        foreach (mb_str_split(json_encode($payload, $flags), 7) as $piece) {
            $out .= $streamer->feed($piece);
        }

        expect($out)->toBe($reply);
    }
});

it('streams the reply and saves the exchange', function () {
    $json = json_encode([
        'reply' => "## Rencana\n- Mulai dari bab 1",
        'work_proposal' => ['summary' => '', 'tasks' => []],
    ]);

    Http::fake([
        '*streamGenerateContent*' => Http::response(sseBody(str_split($json, 15)), 200, ['Content-Type' => 'text/event-stream']),
    ]);

    $user = User::factory()->create();
    $project = $user->workspaces()->create(['name' => 'WS'])->projects()->create(['name' => 'Laporan']);

    $response = $this->actingAs($user)->post(
        route('projects.assistant.stream', $project),
        ['message' => 'Mulai dari mana?'],
        ['Accept' => 'application/json'],
    );

    $response->assertOk();
    $content = $response->streamedContent();

    expect($content)->toContain('event: delta')
        ->and($content)->toContain('event: done')
        ->and($content)->toContain('Rencana');

    $saved = AiMessage::where('project_id', $project->id)->orderBy('id')->get();

    expect($saved)->toHaveCount(2)
        ->and($saved[0]->role)->toBe('user')
        ->and($saved[1]->content)->toBe("## Rencana\n- Mulai dari bab 1");
});

it('sends an error event and saves nothing when the AI call fails', function () {
    Http::fake([
        '*streamGenerateContent*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429),
    ]);

    $user = User::factory()->create();
    $project = $user->workspaces()->create(['name' => 'WS'])->projects()->create(['name' => 'Laporan']);

    $response = $this->actingAs($user)->post(
        route('projects.assistant.stream', $project),
        ['message' => 'Halo'],
        ['Accept' => 'application/json'],
    );

    expect($response->streamedContent())->toContain('event: error');
    expect(AiMessage::count())->toBe(0);
});

it('forbids streaming a chat about another user\'s project', function () {
    Http::fake();

    $owner = User::factory()->create();
    $project = $owner->workspaces()->create(['name' => 'WS'])->projects()->create(['name' => 'Laporan']);

    $this->actingAs(User::factory()->create())
        ->postJson(route('projects.assistant.stream', $project), ['message' => 'Halo'])
        ->assertForbidden();

    Http::assertNothingSent();
});