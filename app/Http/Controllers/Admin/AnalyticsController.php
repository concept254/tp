<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Milestone;
use App\Models\ProgressUpdate;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /**
     * Activity score = 5 per task finished + 2 per milestone hit + 1 per daily update logged.
     * Kept in PHP (not SQL date functions) so it behaves the same on SQLite and MySQL.
     */
    public function __invoke(Request $request)
    {
        $days = in_array($request->integer('days'), [7, 14, 30, 90], true) ? $request->integer('days') : 30;
        $from = now()->subDays($days - 1)->startOfDay();
        $range = collect(range($days - 1, 0))->map(fn ($i) => now()->subDays($i)->toDateString());

        $tasks = Task::get(['id', 'assignee_id', 'status', 'due_date', 'completed_at', 'created_at']);
        $completed = $tasks->filter(fn ($t) => $t->completed_at && $t->completed_at->gte($from));
        $createdByDay = $tasks->filter(fn ($t) => $t->created_at->gte($from))->groupBy(fn ($t) => $t->created_at->toDateString());
        $doneByDay = $completed->groupBy(fn ($t) => $t->completed_at->toDateString());

        $updates = ProgressUpdate::where('work_date', '>=', $from->toDateString())->get(['id', 'user_id', 'hours', 'work_date']);
        $milestones = Milestone::where('is_done', true)->where('done_at', '>=', $from)->get(['id', 'done_by']);

        $people = User::active()->where('role', 'employee')->orderBy('name')->get()->map(function (User $u) use ($tasks, $completed, $updates, $milestones) {
            $mine = $tasks->where('assignee_id', $u->id);
            $done = $completed->where('assignee_id', $u->id);
            $withDue = $done->filter(fn ($t) => $t->due_date);
            $onTime = $withDue->filter(fn ($t) => $t->completed_at->toDateString() <= $t->due_date->toDateString())->count();
            $ups = $updates->where('user_id', $u->id);
            $ms = $milestones->where('done_by', $u->id)->count();

            return [
                'id' => $u->id,
                'name' => $u->name,
                'job_title' => $u->job_title,
                'avatar_url' => $u->avatar_url,
                'open' => $mine->where('status', '!=', 'done')->count(),
                'overdue' => $mine->filter->is_overdue->count(),
                'completed' => $done->count(),
                'milestones' => $ms,
                'updates' => $ups->count(),
                'hours' => round($ups->sum('hours'), 1),
                'on_time_rate' => $withDue->count() ? (int) round($onTime / $withDue->count() * 100) : null,
                'score' => $done->count() * 5 + $ms * 2 + $ups->count(),
            ];
        })->sortByDesc('score')->values();

        $projects = Project::with(['tasks' => fn ($q) => $q->withProgress()])->where('status', '!=', 'completed')->get()
            ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'color' => $p->color, 'progress' => $p->progress, 'tasks' => $p->tasks->count()])->sortByDesc('progress')->values();

        return response()->json([
            'days' => $days,
            'totals' => [
                'completed' => $completed->count(),
                'created' => $tasks->filter(fn ($t) => $t->created_at->gte($from))->count(),
                'updates' => $updates->count(),
                'hours' => round($updates->sum('hours'), 1),
                'avg_project_progress' => $projects->isEmpty() ? 0 : (int) round($projects->avg('progress')),
            ],
            'timeline' => $range->map(fn ($d) => [
                'date' => $d, 'created' => ($createdByDay[$d] ?? collect())->count(), 'completed' => ($doneByDay[$d] ?? collect())->count(),
                'updates' => $updates->filter(fn ($u) => $u->work_date->toDateString() === $d)->count(),
            ])->values(),
            'status' => collect(Task::STATUSES)->map(fn ($s) => ['status' => $s, 'count' => $tasks->where('status', $s)->count()])->values(),
            'people' => $people,
            'projects' => $projects,
        ]);
    }
}
