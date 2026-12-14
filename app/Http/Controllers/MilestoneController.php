<?php

namespace App\Http\Controllers;

use App\Models\Milestone;
use App\Models\Task;
use App\Support\Activity;
use Illuminate\Http\Request;

class MilestoneController extends Controller
{
    private function payload(Task $task): array
    {
        $task = $task->fresh();
        $task->load('milestones');

        return [
            'milestones' => $task->milestones->map->toPortal()->values(),
            'progress' => $task->progress,
            'status' => $task->status,
        ];
    }

    private function visibleMilestone(Request $request, int $id): Milestone
    {
        $m = Milestone::findOrFail($id);
        abort_unless(Task::visibleTo($request->user())->whereKey($m->task_id)->exists(), 404);

        return $m;
    }

    public function store(Request $request, int $task)
    {
        $user = $request->user();
        $task = Task::visibleTo($user)->findOrFail($task);
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'due_date' => ['nullable', 'date']]);

        $task->milestones()->create($data + ['position' => ($task->milestones()->max('position') ?? -1) + 1]);
        $task->syncStatusFromMilestones();
        Activity::log($user, 'milestone.created', "added the milestone “{$data['title']}” to “{$task->title}”", $task, route('tasks.show', $task, false));

        return response()->json($this->payload($task));
    }

    public function update(Request $request, int $milestone)
    {
        $m = $this->visibleMilestone($request, $milestone);
        $data = $request->validate(['title' => ['required', 'string', 'max:160'], 'due_date' => ['nullable', 'date']]);
        $m->update($data);

        return response()->json($this->payload($m->task));
    }

    public function toggle(Request $request, int $milestone)
    {
        $user = $request->user();
        $m = $this->visibleMilestone($request, $milestone);
        $done = ! $m->is_done;
        $m->update(['is_done' => $done, 'done_at' => $done ? now() : null, 'done_by' => $done ? $user->id : null]);

        $task = $m->task;
        $task->syncStatusFromMilestones();
        $verb = $done ? 'completed' : 'reopened';
        Activity::log($user, 'milestone.'.($done ? 'done' : 'reopened'), "{$verb} the milestone “{$m->title}” on “{$task->title}”", $task, route('tasks.show', $task, false));

        return response()->json($this->payload($task));
    }

    public function destroy(Request $request, int $milestone)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only the super admin can delete milestones.');
        $m = Milestone::findOrFail($milestone);
        $task = $m->task;
        $m->delete();
        $task->syncStatusFromMilestones();

        return response()->json($this->payload($task));
    }
}
