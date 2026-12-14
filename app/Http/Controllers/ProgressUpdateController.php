<?php

namespace App\Http\Controllers;

use App\Models\ProgressUpdate;
use App\Models\Task;
use App\Support\Activity;
use App\Support\Uploads;
use Illuminate\Http\Request;

class ProgressUpdateController extends Controller
{
    public function store(Request $request, int $task)
    {
        $user = $request->user();
        $task = Task::visibleTo($user)->findOrFail($task);
        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'work_date' => ['nullable', 'date', 'before_or_equal:today'],
        ] + Uploads::rules());

        $update = $task->updates()->create([
            'user_id' => $user->id,
            'note' => $data['note'],
            'hours' => $data['hours'] ?? null,
            'work_date' => $data['work_date'] ?? now()->toDateString(),
        ]);
        $files = $request->file('files', []);
        if ($files) {
            Uploads::save($files, $update, $user);
        }
        if ($task->status === 'todo') {
            $task->setStatus('in_progress');
        }

        $n = count($files);
        Activity::log($user, 'progress.added', "logged progress on “{$task->title}”".($n ? " with {$n} file".($n > 1 ? 's' : '') : ''), $task, route('tasks.show', $task, false));

        return response()->json(['update' => $update->load(['user', 'attachments'])->toPortal(), 'status' => $task->fresh()->status]);
    }

    public function update(Request $request, int $update)
    {
        $user = $request->user();
        $update = ProgressUpdate::findOrFail($update);
        $task = Task::visibleTo($user)->findOrFail($update->task_id);
        abort_unless($update->user_id === $user->id || $user->isAdmin(), 403, 'You can only edit your own updates.');

        $data = $request->validate([
            'note' => ['required', 'string', 'max:5000'],
            'hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
        ]);
        $update->update($data);
        Activity::log($user, 'progress.updated', "edited a progress note on “{$task->title}”", $task, route('tasks.show', $task, false));

        return response()->json(['update' => $update->load(['user', 'attachments'])->toPortal()]);
    }
}
