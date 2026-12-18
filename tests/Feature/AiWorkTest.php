<?php

use App\Models\AiMessage;
use App\Models\AiWorkProposal;
use App\Models\TaskDraft;
use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.ai.provider' => 'gemini',
        'services.gemini.key' => 'test-key',
        'queue.default' => 'sync', // job langsung dijalankan saat test
    ]);
});

function workProject(User $user): array
{
    $project = $user->workspaces()->create(['name' => 'WS'])
        ->projects()->create(['name' => 'Laporan']);
    $stage = $project->stages()->create(['name' => 'Penulisan', 'position' => 0]);

    $a = $project->tasks()->create(['title' => 'Tulis latar belakang', 'importance' => 2, 'stage_id' => $stage->id]);
    $b = $project->tasks()->create(['title' => 'Olah data survei', 'importance' => 2, 'stage_id' => $stage->id]);
    $done = $project->tasks()->create(['title' => 'Sudah selesai', 'importance' => 1, 'status' => 'done']);

    return [$project, $a, $b, $done];
}

function fakeGeminiText(string $text, int $status = 200): void
{
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::response(
            $status === 200
                ? ['candidates' => [['content' => ['parts' => [['text' => $text]]], 'finishReason' => 'STOP']]]
                : ['error' => ['message' => 'bad request']],
            $status,
        ),
    ]);
}

function pendingProposal(User $user, $project, $task): AiWorkProposal
{
    return AiWorkProposal::create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'summary' => 'Stage Penulisan',
        'status' => 'pending',
        'tasks' => [['task_id' => $task->id, 'title' => $task->title, 'action' => 'draft', 'reason' => '']],
    ]);
}

it('turns a work request into a pending proposal and drops invalid tasks', function () {
    $user = User::factory()->create();
    [$project, $a, $b, $done] = workProject($user);

    fakeGeminiText(json_encode([
        'reply' => 'Saya usulkan mengerjakan latar belakang.',
        'work_proposal' => [
            'summary' => 'Stage Penulisan',
            'tasks' => [
                ['task_id' => $a->id, 'action' => 'draft', 'reason' => ''],
                ['task_id' => $b->id, 'action' => 'skip', 'reason' => 'Butuh data survei'],
                ['task_id' => $done->id, 'action' => 'draft', 'reason' => ''],
                ['task_id' => 999999, 'action' => 'draft', 'reason' => ''],
            ],
        ],
    ]));

    $this->actingAs($user)
        ->post(route('projects.assistant.store', $project), ['message' => 'Kerjakan stage Penulisan'])
        ->assertSessionHasNoErrors();

    $proposal = AiWorkProposal::first();

    expect($proposal->status)->toBe('pending')
        ->and($proposal->tasks)->toHaveCount(2)
        ->and(collect($proposal->tasks)->where('action', 'draft')->pluck('task_id')->all())->toBe([$a->id])
        ->and(TaskDraft::count())->toBe(0)
        ->and(AiMessage::where('role', 'assistant')->first()->proposal_id)->toBe($proposal->id);
});

it('creates no proposal for a normal question', function () {
    $user = User::factory()->create();
    [$project] = workProject($user);

    fakeGeminiText(json_encode([
        'reply' => 'Mulai dari bab pendahuluan.',
        'work_proposal' => ['summary' => '', 'tasks' => []],
    ]));

    $this->actingAs($user)
        ->post(route('projects.assistant.store', $project), ['message' => 'Mulai dari mana?'])
        ->assertSessionHasNoErrors();

    expect(AiWorkProposal::count())->toBe(0)
        ->and(AiMessage::where('role', 'assistant')->first()->content)->toBe('Mulai dari bab pendahuluan.');
});

it('writes drafts after approval and never changes the task status', function () {
    $user = User::factory()->create();
    [$project, $a] = workProject($user);
    $proposal = pendingProposal($user, $project, $a);

    fakeGeminiText('Draf AI - perlu ditinjau sebelum dipakai. Isi latar belakang.');

    $this->actingAs($user)
        ->post(route('proposals.approve', $proposal))
        ->assertSessionHasNoErrors();

    $draft = TaskDraft::first();

    expect($draft->status)->toBe('ready')
        ->and($draft->content)->toContain('Isi latar belakang')
        ->and($a->fresh()->status)->toBe('todo')
        ->and($proposal->fresh()->status)->toBe('approved');
});

it('marks a draft as failed when the AI rejects the request', function () {
    $user = User::factory()->create();
    [$project, $a] = workProject($user);
    $proposal = pendingProposal($user, $project, $a);

    fakeGeminiText('', 400);

    $this->actingAs($user)->post(route('proposals.approve', $proposal));

    $draft = TaskDraft::first();

    expect($draft->status)->toBe('failed')
        ->and($draft->error)->not->toBeNull();
});

it('does not approve the same proposal twice', function () {
    $user = User::factory()->create();
    [$project, $a] = workProject($user);
    $proposal = pendingProposal($user, $project, $a);

    fakeGeminiText('Draf.');

    $this->actingAs($user)->post(route('proposals.approve', $proposal));

    $this->actingAs($user)
        ->post(route('proposals.approve', $proposal))
        ->assertSessionHasErrors('proposal');

    expect(TaskDraft::count())->toBe(1);
});

it('forbids approving another user\'s proposal', function () {
    Http::fake();

    $owner = User::factory()->create();
    [$project, $a] = workProject($owner);
    $proposal = pendingProposal($owner, $project, $a);

    $this->actingAs(User::factory()->create())
        ->post(route('proposals.approve', $proposal))
        ->assertForbidden();

    Http::assertNothingSent();
    expect(TaskDraft::count())->toBe(0);
});

it('saves a ready draft as a task note', function () {
    $user = User::factory()->create();
    [$project, $a] = workProject($user);

    $draft = TaskDraft::create([
        'user_id' => $user->id,
        'project_id' => $project->id,
        'task_id' => $a->id,
        'status' => 'ready',
        'content' => 'Isi draf',
    ]);

    $this->actingAs($user)->post(route('drafts.note', $draft))->assertSessionHasNoErrors();

    $note = $project->notes()->first();

    expect($note->type)->toBe('task')
        ->and($note->task_id)->toBe($a->id)
        ->and($note->content)->toBe('Isi draf');
});

it('forbids touching another user\'s drafts', function () {
    $owner = User::factory()->create();
    [$project, $a] = workProject($owner);

    $draft = TaskDraft::create([
        'user_id' => $owner->id,
        'project_id' => $project->id,
        'task_id' => $a->id,
        'status' => 'ready',
        'content' => 'Rahasia',
    ]);

    $this->actingAs(User::factory()->create())
        ->delete(route('drafts.destroy', $draft))
        ->assertForbidden();
});