<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Milestone;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Inertia\Inertia;

class TaskController extends Controller
{
    private const STATUS_LABELS = ['todo' => 'To do', 'in_progress' => 'In progress', 'review' => 'In review', 'done' => 'Done'];

    private function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:5000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'status' => ['sometimes', 'in:todo,in_progress,review,done'],
            'due_date' => ['nullable', 'date'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'milestones' => ['nullable', 'array', 'max:30'],
            'milestones.*' => ['nullable', 'string', 'max:160'],
        ];
    }

    private function assertProjectAccess(User $user, ?int $projectId): void
    {
        if ($projectId) {
            abort_unless(Project::visibleTo($user)->whereKey($projectId)->exists(), 403, 'You don’t have access to that project.');
        }
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $tasks = Task::visibleTo($user)->withProgress()->with(['project', 'assignee'])
            ->orderByRaw('due_date is null')->orderBy('due_date')->limit(1000)->get();

        return Inertia::render('Tasks/Index', [
            'tasks' => $tasks->map->toCard()->values(),
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'name', 'color']),
            'users' => $user->isAdmin() ? User::active()->orderBy('name')->get()->map->toPortal()->values() : [],
            'filters' => $request->only('project', 'mine', 'status', 'new'),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate($this->rules());
        $this->assertProjectAccess($user, $data['project_id'] ?? null);

        $milestones = collect($data['milestones'] ?? [])->map('trim')->filter()->values();
        unset($data['milestones']);

        $assigneeId = $user->isAdmin() ? ($data['assignee_id'] ?? null) : $user->id;
        unset($data['assignee_id']);
        $task = Task::create($data + ['created_by' => $user->id, 'status' => $data['status'] ?? 'todo', 'assignee_id' => $assigneeId]);
        foreach ($milestones as $i => $title) {
            $task->milestones()->create(['title' => $title, 'position' => $i]);
        }

        $url = route('tasks.show', $task, false);
        Activity::log($user, 'task.created', "created the task “{$task->title}”".($task->project_id ? ' in '.Project::find($task->project_id)->name : ''), $task, $url);
        $assignee = $task->assignee;
        if ($assignee && $assignee->id !== $user->id && ! $assignee->isAdmin()) {
            Activity::tell([$assignee], 'task.assigned', "{$user->name} assigned you the task “{$task->title}”", $url);
        }

        return redirect()->route('tasks.show', $task)->with('success', 'Task created.');
    }

    public function show(Request $request, int $task)
    {
        $user = $request->user();
        $task = Task::visibleTo($user)->withProgress()
            ->with(['project', 'assignee', 'creator', 'milestones', 'updates.user', 'updates.attachments', 'attachments.user'])
            ->findOrFail($task);

        $activity = ActivityLog::with('user')->where('subject_type', Task::class)->where('subject_id', $task->id)->latest()->limit(15)->get();

        return Inertia::render('Tasks/Show', [
            'task' => $task->toCard() + [
                'description' => $task->description,
                'creator' => $task->creator?->name,
                'created_at' => $task->created_at?->toIso8601String(),
                'completed_at' => $task->completed_at?->toIso8601String(),
                'milestones' => $task->milestones->map->toPortal()->values(),
                'updates' => $task->updates->map->toPortal()->values(),
                'attachments' => $task->attachments->map->toPortal()->values(),
            ],
            'activity' => $activity->map->toPortal()->values(),
            'projects' => Project::visibleTo($user)->orderBy('name')->get(['id', 'name', 'color']),
            'users' => $user->isAdmin() ? User::active()->orderBy('name')->get()->map->toPortal()->values() : [],
            'canDelete' => $user->isSuperAdmin(),
        ]);
    }

    public function update(Request $request, int $task)
    {
        $user = $request->user();
        $task = Task::visibleTo($user)->findOrFail($task);
        $data = $request->validate($this->rules());
        $this->assertProjectAccess($user, $data['project_id'] ?? null);
        unset($data['milestones']);

        $oldAssignee = $task->assignee_id;
        if (! $user->isAdmin()) {
            unset($data['assignee_id']); // only admins (re)assign
        }

        $task->fill($data);
        if (isset($data['status']) && $data['status'] !== $task->getOriginal('status')) {
            $task->completed_at = $data['status'] === 'done' ? now() : null;
        }
        $changes = $task->getDirty();
        $task->save();

        if ($changes) {
            $bits = [];
            if (isset($changes['status'])) { $bits[] = 'moved it to '.self::STATUS_LABELS[$task->status]; }
            if (array_key_exists('due_date', $changes)) { $bits[] = 'set the deadline to '.($task->due_date?->format('j M Y') ?? 'none'); }
            if (isset($changes['priority'])) { $bits[] = "changed the priority to {$task->priority}"; }
            if (array_key_exists('assignee_id', $changes)) { $bits[] = 'changed the assignee'; }
            if (! $bits) { $bits[] = 'edited it'; }
            Activity::log($user, 'task.updated', "updated “{$task->title}”: ".implode(', ', $bits), $task, route('tasks.show', $task, false));

            if ($task->assignee_id && $task->assignee_id !== $oldAssignee && $task->assignee_id !== $user->id && ! $task->assignee->isAdmin()) {
                Activity::tell([$task->assignee], 'task.assigned', "{$user->name} assigned you the task “{$task->title}”", route('tasks.show', $task, false));
            }
        }

        return back()->with('success', 'Task saved.');
    }

    /** Used by the board when a card is dragged to another column. */
    public function status(Request $request, int $task)
    {
        $user = $request->user();
        $task = Task::visibleTo($user)->findOrFail($task);
        $status = $request->validate(['status' => ['required', 'in:todo,in_progress,review,done']])['status'];

        if ($task->status !== $status) {
            $task->setStatus($status);
            Activity::log($user, 'task.updated', "moved “{$task->title}” to ".self::STATUS_LABELS[$status], $task, route('tasks.show', $task, false));
        }
        $task->loadCount(['milestones', 'milestones as done_milestones_count' => fn ($q) => $q->where('is_done', true)]);

        return response()->json(['task' => $task->load(['project', 'assignee'])->toCard()]);
    }

    public function destroy(Request $request, int $task)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only the super admin can delete tasks.');
        $task = Task::with(['attachments', 'updates.attachments'])->findOrFail($task);
        foreach ($task->attachments as $a) { $a->deleteFile(); $a->delete(); }
        foreach ($task->updates as $u) { foreach ($u->attachments as $a) { $a->deleteFile(); $a->delete(); } }
        $title = $task->title;
        $projectId = $task->project_id;
        $task->delete();
        Activity::log($request->user(), 'task.deleted', "deleted the task “{$title}”");

        return redirect($projectId ? route('projects.show', $projectId) : route('tasks.index'))->with('success', 'Task deleted.');
    }
}
