<?php

namespace Database\Seeders;

use App\Models\Project;
use App\Models\ProgressUpdate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Optional sample data: php artisan db:seed --class=DemoSeeder  (all demo passwords: Password123) */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'super_admin')->first() ?? User::first();
        $people = collect([
            ['Thandi Mokoena', 'thandi@teeproperties.test', 'Property Manager'],
            ['Sipho Dlamini', 'sipho@teeproperties.test', 'Site Supervisor'],
            ['Aisha Patel', 'aisha@teeproperties.test', 'Leasing Agent'],
        ])->map(fn ($p) => User::firstOrCreate(['email' => $p[1]], [
            'name' => $p[0], 'job_title' => $p[2], 'password' => 'Password123', 'role' => 'employee', 'is_active' => true, 'email_verified_at' => now(),
        ]));

        $project = Project::firstOrCreate(['name' => 'Riverside Block A refurbishment'], [
            'description' => 'Repaint, re-tile and re-wire the ground floor units before the new tenancy cycle.',
            'status' => 'active', 'priority' => 'high', 'color' => '#ED1E24', 'start_date' => now()->subDays(12), 'due_date' => now()->addDays(30), 'created_by' => $admin->id,
        ]);
        $project->members()->syncWithoutDetaching($people->pluck('id')->push($admin->id)->all());

        $samples = [
            ['Get three quotes for electrical rewiring', 0, 'done', ['Brief contractors', 'Site walk-through', 'Compare quotes']],
            ['Repaint units 1 to 6', 1, 'in_progress', ['Buy paint', 'Prep walls', 'First coat', 'Second coat']],
            ['Update tenant notice board', 2, 'todo', []],
            ['Inspect roof drainage', 1, 'review', ['Photograph gutters', 'Write report']],
        ];
        foreach ($samples as $i => [$title, $who, $status, $ms]) {
            $task = Task::firstOrCreate(['title' => $title], [
                'project_id' => $project->id, 'assignee_id' => $people[$who]->id, 'created_by' => $admin->id,
                'status' => $status, 'priority' => ['medium', 'high', 'low', 'medium'][$i], 'due_date' => now()->addDays(3 + $i * 4),
                'completed_at' => $status === 'done' ? now()->subDays(2) : null,
            ]);
            if (! $task->milestones()->exists()) {
                foreach ($ms as $k => $m) {
                    $task->milestones()->create(['title' => $m, 'position' => $k, 'is_done' => $status === 'done' || ($status !== 'todo' && $k < intdiv(count($ms), 2)), 'done_at' => now()->subDay()]);
                }
            }
            if ($status !== 'todo' && ! $task->updates()->exists()) {
                ProgressUpdate::create(['task_id' => $task->id, 'user_id' => $people[$who]->id, 'note' => 'Good progress today; on track.', 'hours' => 3.5, 'work_date' => now()->toDateString()]);
            }
        }
    }
}
