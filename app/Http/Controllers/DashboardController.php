<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\ProgressUpdate;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();

        return $user->isAdmin() ? $this->admin() : $this->employee($user);
    }

    private function employee(User $user)
    {
        $mine = fn () => Task::where('assignee_id', $user->id);

        $focus = $mine()->where('status', '!=', 'done')->withProgress()->with('project')
            ->orderByRaw('due_date is null')->orderBy('due_date')->limit(8)->get();

        $needsUpdate = $mine()->where('status', 'in_progress')->withProgress()->with('project')
            ->whereDoesntHave('updates', fn ($q) => $q->whereDate('work_date', now()->toDateString()))->limit(4)->get();

        $projects = Project::visibleTo($user)->where('status', '!=', 'completed')
            ->with(['members', 'tasks' => fn ($q) => $q->withProgress()])->latest()->limit(6)->get();

        $recent = ProgressUpdate::with('task:id,title')->where('user_id', $user->id)->latest()->limit(5)->get();

        return Inertia::render('Dashboard/Employee', [
            'stats' => [
                'open' => $mine()->where('status', '!=', 'done')->count(),
                'due_soon' => $mine()->where('status', '!=', 'done')->whereBetween('due_date', [now()->toDateString(), now()->addDays(7)->toDateString()])->count(),
                'overdue' => $mine()->where('status', '!=', 'done')->whereDate('due_date', '<', now()->toDateString())->count(),
                'done_week' => $mine()->where('status', 'done')->where('completed_at', '>=', now()->startOfWeek())->count(),
            ],
            'focus' => $focus->map->toCard()->values(),
            'needs_update' => $needsUpdate->map->toCard()->values(),
            'projects' => $projects->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'color' => $p->color, 'progress' => $p->progress,
                'task_count' => $p->tasks->count(), 'due_date' => $p->due_date?->toDateString(),
            ])->values(),
            'recent' => $recent->map(fn ($u) => ['id' => $u->id, 'note' => $u->note, 'task' => $u->task?->title, 'task_id' => $u->task_id, 'created_at' => $u->created_at->toIso8601String()])->values(),
        ]);
    }

    private function admin()
    {
        $open = Task::where('status', '!=', 'done');
        $team = User::active()->where('role', 'employee')->orderBy('name')->get();
        $openByUser = Task::where('status', '!=', 'done')->selectRaw('assignee_id, count(*) as c')->groupBy('assignee_id')->pluck('c', 'assignee_id');
        $overdueByUser = Task::where('status', '!=', 'done')->whereDate('due_date', '<', now()->toDateString())->selectRaw('assignee_id, count(*) as c')->groupBy('assignee_id')->pluck('c', 'assignee_id');

        return Inertia::render('Dashboard/Admin', [
            'stats' => [
                'team' => $team->count(),
                'online' => $team->filter->is_online->count(),
                'projects' => Project::where('status', 'active')->count(),
                'open_tasks' => (clone $open)->count(),
                'overdue' => (clone $open)->whereDate('due_date', '<', now()->toDateString())->count(),
                'in_review' => Task::where('status', 'review')->count(),
            ],
            'team' => $team->map(fn ($u) => $u->toPortal() + [
                'open' => (int) ($openByUser[$u->id] ?? 0),
                'overdue' => (int) ($overdueByUser[$u->id] ?? 0),
                'last_seen_at' => $u->last_seen_at?->toIso8601String(),
            ])->values(),
            'activity' => ActivityLog::with('user')->latest()->limit(14)->get()->map->toPortal()->values(),
            'review' => Task::where('status', 'review')->with(['assignee', 'project'])->withProgress()->latest('updated_at')->limit(6)->get()->map->toCard()->values(),
        ]);
    }
}
