<?php

namespace App\Http\Controllers;

use App\Models\WorkItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
}