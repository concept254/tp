<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ProgressUpdate;
use App\Models\Task;
use App\Models\User;
use App\Notifications\WelcomeCredentials;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class UserController extends Controller
{
    private function canManage(User $actor, User $target): bool
    {
        return $actor->isSuperAdmin() || $target->role === 'employee' || $actor->id === $target->id;
    }

    private function newPassword(): string
    {
        return Str::password(12, true, true, false, false);
    }

    public function index(Request $request)
    {
        $open = Task::where('status', '!=', 'done')->selectRaw('assignee_id, count(*) as c')->groupBy('assignee_id')->pluck('c', 'assignee_id');
        $done = Task::where('status', 'done')->selectRaw('assignee_id, count(*) as c')->groupBy('assignee_id')->pluck('c', 'assignee_id');

        $users = User::orderByDesc('is_active')->orderBy('name')->get()->map(fn (User $u) => $u->toPortal() + [
            'open' => (int) ($open[$u->id] ?? 0),
            'done' => (int) ($done[$u->id] ?? 0),
            'last_seen_at' => $u->last_seen_at?->toIso8601String(),
            'can_manage' => $this->canManage($request->user(), $u),
        ]);

        return Inertia::render('Admin/Users/Index', ['users' => $users->values()]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', 'in:employee,admin,super_admin'],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
            'email_login' => ['boolean'],
        ]);

        $role = $actor->isSuperAdmin() ? ($data['role'] ?? 'employee') : 'employee';
        $password = $data['password'] ?? $this->newPassword();

        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'job_title' => $data['job_title'] ?? null,
            'phone' => $data['phone'] ?? null, 'role' => $role, 'password' => $password,
            'is_active' => true, 'must_change_password' => true, 'email_verified_at' => now(),
        ]);

        $emailed = false;
        if (! empty($data['email_login'])) {
            try {
                $user->notify(new WelcomeCredentials($password));
                $emailed = true;
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return back()->with('success', "{$user->name} has been registered.".($emailed ? ' Login details were emailed.' : ''))
            ->with('credentials', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
    }

    public function show(Request $request, User $user)
    {
        $tasks = Task::where('assignee_id', $user->id)->withProgress()->with(['project', 'assignee'])
            ->orderByRaw("status = 'done'")->orderByRaw('due_date is null')->orderBy('due_date')->limit(100)->get();
        $updates = ProgressUpdate::with('task:id,title')->where('user_id', $user->id)->latest()->limit(10)->get();

        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->toDateString());
        $byDay = ProgressUpdate::where('user_id', $user->id)->where('work_date', '>=', $days->first())->get()->groupBy(fn ($u) => $u->work_date->toDateString());

        return Inertia::render('Admin/Users/Show', [
            'person' => $user->toPortal() + [
                'last_seen_at' => $user->last_seen_at?->toIso8601String(),
                'joined' => $user->created_at?->toDateString(),
                'can_manage' => $this->canManage($request->user(), $user),
            ],
            'stats' => [
                'open' => $tasks->where('status', '!=', 'done')->count(),
                'done' => $tasks->where('status', 'done')->count(),
                'overdue' => $tasks->filter->is_overdue->count(),
                'hours' => (float) ProgressUpdate::where('user_id', $user->id)->sum('hours'),
                'updates' => ProgressUpdate::where('user_id', $user->id)->count(),
            ],
            'tasks' => $tasks->map->toCard()->values(),
            'updates' => $updates->map(fn ($u) => ['id' => $u->id, 'note' => $u->note, 'task' => $u->task?->title, 'task_id' => $u->task_id, 'hours' => $u->hours, 'created_at' => $u->created_at->toIso8601String()])->values(),
            'daily' => $days->map(fn ($d) => ['date' => $d, 'updates' => ($byDay[$d] ?? collect())->count(), 'hours' => round(($byDay[$d] ?? collect())->sum('hours'), 1)])->values(),
            'activity' => ActivityLog::where('user_id', $user->id)->latest()->limit(12)->get()->map->toPortal()->values(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        abort_unless($this->canManage($actor, $user), 403);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$user->id],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'role' => ['nullable', 'in:employee,admin,super_admin'],
        ]);
        if (! $actor->isSuperAdmin() || $actor->id === $user->id) {
            unset($data['role']); // only a super admin changes roles, never their own
        }
        $user->update($data);

        return back()->with('success', 'Details saved.');
    }

    public function toggle(Request $request, User $user)
    {
        abort_unless($this->canManage($request->user(), $user) && $request->user()->id !== $user->id, 403, 'You can’t change this account’s status.');
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', $user->is_active ? "{$user->name} is active again." : "{$user->name} has been deactivated and can no longer sign in.");
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($this->canManage($request->user(), $user), 403);
        $password = $this->newPassword();
        $user->update(['password' => $password, 'must_change_password' => true]);

        return back()->with('success', 'Password reset.')->with('credentials', ['name' => $user->name, 'email' => $user->email, 'password' => $password]);
    }
}
