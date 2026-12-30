<?php

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskListController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NoteListController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\FocusController;
use App\Http\Controllers\WorkInboxController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\DependencyController;
use App\Http\Controllers\ProjectAssistantController;
use App\Http\Controllers\AiWorkController;
use App\Http\Controllers\IntakeController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome');
})->name('home');

Route::get('avatars/{filename}', function ($filename) {
    $path = storage_path('app/private/avatars/' . $filename);
    if (!file_exists($path)) {
        abort(404);
    }

    return response()->file($path, [
        'Content-Type' => mime_content_type($path),
        'Cache-Control' => 'public, max-age=86400',
        'X-Inertia' => '',
    ]);
})->name('avatar.serve');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('tasks', [TaskListController::class, 'index'])->name('tasks.index');
    Route::patch('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::resource('projects', ProjectController::class)->except(['create', 'edit']);
    Route::post('projects/{project}/tasks', [TaskController::class, 'store'])->name('projects.tasks.store');
    Route::post('projects/{project}/notes', [NoteController::class, 'store'])->name('projects.notes.store');

    Route::patch('notes/{note}', [NoteController::class, 'update'])->name('notes.update');
    Route::delete('notes/{note}', [NoteController::class, 'destroy'])->name('notes.destroy');
    Route::get('notes', [NoteListController::class, 'index'])->name('notes.index');
    Route::post('notes', [NoteListController::class, 'store'])->name('notes.store');
    Route::get('notes/{note}', [NoteController::class, 'show'])->name('notes.show');
    Route::patch('notes/{note}/pin', [NoteController::class, 'pin'])->name('notes.pin');

    Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
    Route::post('calendar', [CalendarController::class, 'store'])->name('calendar.store');
    Route::delete('calendar/{event}', [CalendarController::class, 'destroy'])->name('calendar.destroy');

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
    Route::post('documents', [DocumentController::class, 'store'])->name('documents.store');
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])->name('documents.download');
    Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->name('documents.destroy');

    Route::get('documents/{document}/preview', [DocumentController::class, 'preview'])->name('documents.preview');
    Route::get('documents/{document}/preview-file', [DocumentController::class, 'previewFile'])->name('documents.preview-file');

    Route::get('search', SearchController::class)->name('search');

    Route::get('focus/{task}', [FocusController::class, 'show'])->name('focus.show');
    Route::post('focus/{task}/sessions', [FocusController::class, 'logSession'])->name('focus.sessions');
    Route::post('focus/{task}/checklist', [FocusController::class, 'addItem'])->name('focus.checklist.add');
    Route::patch('checklist/{item}', [FocusController::class, 'toggleItem'])->name('focus.checklist.toggle');
    Route::delete('checklist/{item}', [FocusController::class, 'removeItem'])->name('focus.checklist.remove');

    Route::resource('inbox', WorkInboxController::class)
        ->parameters(['inbox' => 'workItem'])
        ->only(['index', 'store', 'show', 'update', 'destroy']);

    Route::put('inbox/{workItem}/plan', [WorkInboxController::class, 'savePlan'])->name('inbox.plan');
    Route::post('inbox/{workItem}/generate', [WorkInboxController::class, 'generate'])->name('inbox.generate');

    Route::post('projects/{project}/stages', [StageController::class, 'store'])->name('projects.stages.store');
    Route::patch('stages/{stage}', [StageController::class, 'update'])->name('stages.update');
    Route::delete('stages/{stage}', [StageController::class, 'destroy'])->name('stages.destroy');

    Route::post('tasks/{task}/dependencies', [DependencyController::class, 'store'])->name('tasks.dependencies.store');
    Route::delete('tasks/{task}/dependencies/{dependency}', [DependencyController::class, 'destroy'])->name('tasks.dependencies.destroy');

    Route::post('inbox/{workItem}/ai-plan', [WorkInboxController::class, 'aiPlan'])
        ->middleware('throttle:6,1')
        ->name('inbox.ai-plan');

    Route::post('projects/{project}/assistant', [ProjectAssistantController::class, 'store'])
        ->middleware('throttle:20,1')
        ->name('projects.assistant.store');
    Route::delete('projects/{project}/assistant', [ProjectAssistantController::class, 'destroy'])
        ->name('projects.assistant.destroy');

    Route::post('proposals/{proposal}/approve', [AiWorkController::class, 'approve'])->name('proposals.approve');
    Route::post('proposals/{proposal}/dismiss', [AiWorkController::class, 'dismiss'])->name('proposals.dismiss');
    Route::post('drafts/{draft}/retry', [AiWorkController::class, 'retryDraft'])->name('drafts.retry');
    Route::post('drafts/{draft}/note', [AiWorkController::class, 'draftToNote'])->name('drafts.note');
    Route::delete('drafts/{draft}', [AiWorkController::class, 'destroyDraft'])->name('drafts.destroy');

    Route::get('documents/{document}/preview-data', [DocumentController::class, 'previewData'])->name('documents.preview-data');

    Route::post('projects/{project}/assistant/stream', [ProjectAssistantController::class, 'stream'])
        ->middleware('throttle:20,1')
        ->name('projects.assistant.stream');

    Route::post('focus/{task}/drafts', [AiWorkController::class, 'storeDraft'])->name('focus.drafts.store');
    Route::patch('drafts/{draft}', [AiWorkController::class, 'updateDraft'])->name('drafts.update');

    Route::post('intake', [IntakeController::class, 'store'])->middleware('throttle:10,1')->name('intake.store');
    Route::post('intake/{workItem}/reply', [IntakeController::class, 'reply'])->middleware('throttle:10,1')->name('intake.reply');
    Route::post('intake/{workItem}/retry', [IntakeController::class, 'retry'])->middleware('throttle:10,1')->name('intake.retry');
    Route::delete('intake/{workItem}', [IntakeController::class, 'cancel'])->name('intake.cancel');
});

require __DIR__ . '/settings.php';
