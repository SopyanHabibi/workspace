<?php

namespace App\Http\Controllers;

use App\Models\WorkItem;
use App\Services\Planning\PlanValidator;
use App\Services\Planning\ProjectGenerator;
use App\Services\Ai\AiException;
use App\Services\Ai\AiPlanner;
use App\Services\Planning\PlanRules;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class WorkInboxController extends Controller
{
    public function index(Request $request)
    {
        $items = WorkItem::where('user_id', $request->user()->id)
            ->latest()
            ->get(['id', 'title', 'brief', 'deadline', 'status', 'project_id', 'created_at']);

        return Inertia::render('inbox/Index', ['items' => $items]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'brief' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
        ]);

        $item = WorkItem::create($data + ['user_id' => $request->user()->id]);

        $request->user()->activityLogs()->create([
            'action' => 'created',
            'subject_type' => WorkItem::class,
            'subject_id' => $item->id,
            'description' => "Menambahkan pekerjaan \"{$item->title}\" ke Inbox",
        ]);

        return to_route('inbox.index');
    }

    public function show(WorkItem $workItem)
    {
        Gate::authorize('view', $workItem);

        return Inertia::render('inbox/Show', ['item' => $workItem]);
    }

    public function update(Request $request, WorkItem $workItem)
    {
        Gate::authorize('update', $workItem);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'brief' => ['nullable', 'string', 'max:5000'],
            'deadline' => ['nullable', 'date'],
        ]);

        $workItem->update($data);

        return back();
    }

    public function destroy(WorkItem $workItem)
    {
        Gate::authorize('delete', $workItem);

        $workItem->delete();

        return to_route('inbox.index');
    }

    public function savePlan(Request $request, WorkItem $workItem)
    {
        Gate::authorize('update', $workItem);

        if ($workItem->status === 'converted') {
            throw ValidationException::withMessages([
                'plan' => 'Pekerjaan ini sudah dijadikan project.',
            ]);
        }

        $validated = $request->validate(PlanRules::rules(), [], PlanRules::attributes());
        $problems = PlanValidator::problems($validated['plan']);

        if ($problems) {
            throw ValidationException::withMessages([
                'plan' => implode(' ', $problems),
            ]);
        }

        $workItem->update([
            'plan' => $validated['plan'],
            'status' => 'planned',
        ]);

        return back();
    }

    public function generate(WorkItem $workItem, ProjectGenerator $generator)
    {
        Gate::authorize('update', $workItem);

        if ($workItem->status !== 'planned' || empty($workItem->plan)) {
            throw ValidationException::withMessages([
                'plan' => 'Simpan rancangan project terlebih dahulu.',
            ]);
        }

        $problems = PlanValidator::problems($workItem->plan);

        if ($problems) {
            throw ValidationException::withMessages([
                'plan' => implode(' ', $problems),
            ]);
        }

        $project = $generator->generate($workItem);

        return to_route('projects.show', $project);
    }

    public function aiPlan(Request $request, WorkItem $workItem, AiPlanner $planner)
    {
        Gate::authorize('update', $workItem);

        if ($workItem->status === 'converted') {
            throw ValidationException::withMessages([
                'plan' => 'Pekerjaan ini sudah dijadikan project.',
            ]);
        }

        try {
            $result = $planner->plan($workItem);
        } catch (AiException $e) {
            throw ValidationException::withMessages(['plan' => $e->getMessage()]);
        }

        $workItem->update([
            'plan' => $result['plan'],
            'status' => 'planned',
        ]);

        $tokens = ($result['usage']['input_tokens'] ?? 0) + ($result['usage']['output_tokens'] ?? 0);

        $request->user()->activityLogs()->create([
            'action' => 'ai_planned',
            'subject_type' => WorkItem::class,
            'subject_id' => $workItem->id,
            'description' => "Menyusun rancangan \"{$workItem->title}\" dengan AI ({$tokens} token)",
        ]);

        return back();
    }

    // private function planRules(): array
    // {
    //     return [
    //         'plan' => ['required', 'array'],
    //         'plan.project.name' => ['required', 'string', 'max:255'],
    //         'plan.project.description' => ['nullable', 'string', 'max:2000'],
    //         'plan.stages' => ['required', 'array', 'min:1', 'max:15'],
    //         'plan.stages.*.name' => ['required', 'string', 'max:255'],
    //         'plan.stages.*.tasks' => ['present', 'array', 'max:50'],
    //         'plan.stages.*.tasks.*.key' => ['required', 'string', 'max:50'],
    //         'plan.stages.*.tasks.*.title' => ['required', 'string', 'max:255'],
    //         'plan.stages.*.tasks.*.importance' => ['required', 'integer', 'between:1,3'],
    //         'plan.stages.*.tasks.*.due_date' => ['nullable', 'date'],
    //         'plan.stages.*.tasks.*.depends_on' => ['present', 'array'],
    //         'plan.stages.*.tasks.*.depends_on.*' => ['string', 'max:50'],
    //     ];
    // }

    // private function planAttributes(): array
    // {
    //     return [
    //         'plan.project.name' => 'nama project',
    //         'plan.stages' => 'tahapan',
    //         'plan.stages.*.name' => 'nama tahapan',
    //         'plan.stages.*.tasks.*.title' => 'judul task',
    //         'plan.stages.*.tasks.*.due_date' => 'tanggal deadline task',
    //     ];
    // }
}