<?php

use App\Models\User;
use App\Models\WorkItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('local');

    config([
        'services.ai.provider' => 'gemini',
        'services.gemini.key' => 'test-key',
    ]);
});

function geminiBody(array $payload): array
{
    return [
        'candidates' => [['content' => ['parts' => [['text' => json_encode($payload)]]], 'finishReason' => 'STOP']],
        'usageMetadata' => ['promptTokenCount' => 10, 'candidatesTokenCount' => 10],
    ];
}

function analysisBody(string $deadline = '', bool $vague = false): array
{
    return geminiBody([
        'title' => 'Laporan project',
        'deadline' => $deadline,
        'too_vague' => $vague,
        'questions' => [],
    ]);
}

function intakePlan(): array
{
    return [
        'project' => ['name' => 'Laporan Project', 'description' => 'Deskripsi'],
        'stages' => [[
            'name' => 'Penulisan',
            'tasks' => [
                ['key' => 't1', 'title' => 'Susun kerangka', 'importance' => 3, 'due_date' => now()->addDays(3)->toDateString(), 'depends_on' => []],
                ['key' => 't2', 'title' => 'Tulis isi laporan', 'importance' => 2, 'due_date' => now()->addDays(10)->toDateString(), 'depends_on' => ['t1']],
            ],
        ]],
    ];
}

function fakeAi(array ...$bodies): void
{
    $sequence = Http::sequence();

    foreach ($bodies as $body) {
        $sequence->push($body);
    }

    Http::fake(['generativelanguage.googleapis.com/*' => $sequence]);
}

function questionsItem(User $user): WorkItem
{
    return WorkItem::create([
        'user_id' => $user->id,
        'title' => 'Laporan',
        'status' => 'draft',
        'intake' => [
            ['role' => 'user', 'content' => 'Aku ada tugas laporan project'],
            ['role' => 'assistant', 'content' => 'Deadline-nya kapan?', 'kind' => 'questions'],
        ],
    ]);
}

it('asks for the deadline and files when both are missing', function () {
    fakeAi(analysisBody());

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('intake.store'), ['message' => 'Aku ada tugas membuat laporan project'])
        ->assertSessionHasNoErrors();

    $item = WorkItem::first();
    $last = collect($item->intake)->last();

    expect($item->status)->toBe('draft')
        ->and($item->plan)->toBeNull()
        ->and($last['kind'])->toBe('questions')
        ->and($last['content'])->toContain('Deadline-nya kapan')
        ->and($last['content'])->toContain('file tambahan');

    Http::assertSentCount(1);
});

it('builds the plan straight away when the deadline and files are provided', function () {
    $deadline = now()->addDays(14)->toDateString();
    fakeAi(analysisBody($deadline), geminiBody(intakePlan()));

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('intake.store'), [
            'message' => 'Tugas laporan project, deadline 2 minggu lagi',
            'files' => [UploadedFile::fake()->create('instruksi.pdf', 100, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    $item = WorkItem::with('attachments')->first();

    expect($item->status)->toBe('planned')
        ->and($item->deadline->toDateString())->toBe($deadline)
        ->and($item->plan['stages'][0]['tasks'])->toHaveCount(2)
        ->and($item->attachments)->toHaveCount(1);

    Http::assertSentCount(2);
});

it('continues to the plan after the user answers', function () {
    $deadline = now()->addDays(10)->toDateString();
    fakeAi(analysisBody($deadline), geminiBody(intakePlan()));

    $user = User::factory()->create();
    $item = questionsItem($user);

    $this->actingAs($user)
        ->post(route('intake.reply', $item), ['message' => 'Deadline-nya 10 hari lagi'])
        ->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->status)->toBe('planned')
        ->and($item->deadline->toDateString())->toBe($deadline);
});

it('falls back to a default deadline and says so when the user skips', function () {
    fakeAi(analysisBody(''), geminiBody(intakePlan()));

    $user = User::factory()->create();
    $item = questionsItem($user);

    $this->actingAs($user)
        ->post(route('intake.reply', $item))
        ->assertSessionHasNoErrors();

    $item->refresh();

    expect($item->status)->toBe('planned')
        ->and($item->deadline->toDateString())->toBe(now()->addDays(14)->toDateString())
        ->and($item->plan['project']['description'])->toContain('Asumsi');
});

it('keeps the request and allows a retry when the AI call fails', function () {
    Http::fake(['generativelanguage.googleapis.com/*' => Http::response(['error' => ['status' => 'RESOURCE_EXHAUSTED']], 429)]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('intake.store'), ['message' => 'Tugas laporan'])
        ->assertSessionHasErrors('message');

    $item = WorkItem::first();

    expect($item)->not->toBeNull()
        ->and(collect($item->intake)->last()['role'])->toBe('user');

    fakeAi(analysisBody());

    $this->actingAs($user)->post(route('intake.retry', $item))->assertSessionHasNoErrors();

    expect(collect($item->fresh()->intake)->last()['kind'])->toBe('questions');
});

it('creates documents and calendar events when the plan becomes a project', function () {
    $user = User::factory()->create();
    $path = 'documents/abc-instruksi.pdf';
    Storage::disk('local')->put($path, 'pdf');

    $item = WorkItem::create([
        'user_id' => $user->id,
        'title' => 'Laporan Project',
        'status' => 'planned',
        'deadline' => now()->addDays(14)->toDateString(),
        'plan' => intakePlan(),
    ]);

    $item->attachments()->create([
        'original_name' => 'instruksi.pdf',
        'path' => $path,
        'mime_type' => 'application/pdf',
        'size' => 3,
    ]);

    $this->actingAs($user)->post(route('inbox.generate', $item))->assertSessionHasNoErrors();

    $project = $item->fresh()->project;

    expect($project->documents)->toHaveCount(1)
        ->and($project->documents->first()->original_name)->toBe('instruksi.pdf')
        ->and($project->documents->first()->category)->toBe('report')
        ->and($project->events()->count())->toBe(2) // deadline project + milestone stage
        ->and($item->attachments()->count())->toBe(0);

    Storage::disk('local')->assertExists($path);
});

it('removes the attached files when the request is cancelled', function () {
    $user = User::factory()->create();
    $path = 'documents/abc-instruksi.pdf';
    Storage::disk('local')->put($path, 'pdf');

    $item = questionsItem($user);
    $item->attachments()->create(['original_name' => 'instruksi.pdf', 'path' => $path, 'mime_type' => 'application/pdf', 'size' => 3]);

    $this->actingAs($user)->delete(route('intake.cancel', $item))->assertRedirect();

    expect(WorkItem::count())->toBe(0);
    Storage::disk('local')->assertMissing($path);
});

it('forbids replying to or cancelling another user\'s request', function () {
    Http::fake();

    $owner = User::factory()->create();
    $item = questionsItem($owner);
    $intruder = User::factory()->create();

    $this->actingAs($intruder)->post(route('intake.reply', $item), ['message' => 'x'])->assertForbidden();
    $this->actingAs($intruder)->delete(route('intake.cancel', $item))->assertForbidden();

    Http::assertNothingSent();
    expect(WorkItem::count())->toBe(1);
});

it('shows the active request on the dashboard', function () {
    $user = User::factory()->create();
    $item = questionsItem($user);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn ($page) => $page->where('intake.id', $item->id)->where('intake.status', 'draft'));
});