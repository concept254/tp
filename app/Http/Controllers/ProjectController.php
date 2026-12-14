<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProjectController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:140'],
            'description' => ['nullable', 'string', 'max:5000'],
            'status' => ['required', 'in:planning,active,on_hold,completed'],
            'priority' => ['required', 'in:low,medium,high,urgent'],
            'color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:users,id'],
        ];
    }

    private function card(Project $p): array
    {
        return [
            'id' => $p->id,
            'name' => $p->name,
            'description' => $p->description,
            'status' => $p->status,
            'priority' => $p->priority,
            'color' => $p->color,
            'start_date' => $p->start_date?->toDateString(),
            'due_date' => $p->due_date?->toDateString(),
            'is_overdue' => $p->is_overdue,
            'progress' => $p->progress,
            'task_count' => $p->tasks->count(),
            'done_count' => $p->tasks->where('status', 'done')->count(),
            'members' => $p->members->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'avatar_url' => $u->avatar_url])->values(),
        ];
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $projects = Project::visibleTo($user)
            ->with(['members', 'tasks' => fn ($q) => $q->withProgress()])
            ->latest()->get();

        return Inertia::render('Projects/Index', [
            'projects' => $projects->map(fn ($p) => $this->card($p))->values(),
            'users' => $user->isAdmin() ? User::active()->orderBy('name')->get()->map->toPortal()->values() : [],
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate($this->rules());
        $members = $user->isAdmin() ? ($data['member_ids'] ?? []) : [];
        unset($data['member_ids']);

        $project = Project::create($data + ['created_by' => $user->id, 'color' => $data['color'] ?? '#14595E']);
        $project->members()->sync(array_unique(array_merge($members, [$user->id])));

        Activity::log($user, 'project.created', "created the project “{$project->name}”", $project, route('projects.show', $project, false));

        return redirect()->route('projects.show', $project)->with('success', 'Project created.');
    }

    public function show(Request $request, int $project)
    {
        $user = $request->user();
        $project = Project::visibleTo($user)->with(['members', 'creator', 'attachments.user', 'tasks' => fn ($q) => $q->withProgress()->with('assignee')->orderByRaw('due_date is null')->orderBy('due_date')])->findOrFail($project);

        $activity = ActivityLog::with('user')->where('subject_type', Project::class)->where('subject_id', $project->id)->latest()->limit(12)->get();

        return Inertia::render('Projects/Show', [
            'project' => $this->card($project) + [
                'creator' => $project->creator?->name,
                'created_at' => $project->created_at?->toIso8601String(),
                'attachments' => $project->attachments->map->toPortal()->values(),
            ],
            'tasks' => $project->tasks->map(fn ($t) => $t->setRelation('project', $project)->toCard())->values(),
            'activity' => $activity->map->toPortal()->values(),
            'users' => $user->isAdmin() ? User::active()->orderBy('name')->get()->map->toPortal()->values() : [],
            'canDelete' => $user->isSuperAdmin(),
        ]);
    }

    public function update(Request $request, int $project)
    {
        $user = $request->user();
        $project = Project::visibleTo($user)->findOrFail($project);
        $data = $request->validate($this->rules());
        $members = $data['member_ids'] ?? null;
        unset($data['member_ids']);

        $project->update($data);
        if ($user->isAdmin() && $members !== null) {
            $project->members()->sync(array_unique(array_merge($members, [$project->created_by])));
        }

        Activity::log($user, 'project.updated', "updated the project “{$project->name}”", $project, route('projects.show', $project, false));

        return back()->with('success', 'Project saved.');
    }

    public function destroy(Request $request, int $project)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only the super admin can delete projects.');
        $project = Project::with(['attachments', 'tasks.attachments', 'tasks.updates.attachments'])->findOrFail($project);

        foreach ($project->attachments as $a) { $a->deleteFile(); $a->delete(); }
        foreach ($project->tasks as $task) {
            foreach ($task->attachments as $a) { $a->deleteFile(); $a->delete(); }
            foreach ($task->updates as $u) { foreach ($u->attachments as $a) { $a->deleteFile(); $a->delete(); } }
        }
        $name = $project->name;
        $project->delete();
        Activity::log($request->user(), 'project.deleted', "deleted the project “{$name}”");

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }
}
