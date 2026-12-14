<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Support\Activity;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'portal:send-reminders';

    protected $description = 'Remind assignees about tasks due today/tomorrow and tell admins what is overdue';

    public function handle(): int
    {
        $today = now()->toDateString();
        $tomorrow = now()->addDay()->toDateString();

        Task::where('status', '!=', 'done')->whereIn('due_date', [$today, $tomorrow])->whereNotNull('assignee_id')->with('assignee')->get()
            ->each(function (Task $t) use ($today) {
                if ($t->assignee?->is_active) {
                    $when = $t->due_date->toDateString() === $today ? 'today' : 'tomorrow';
                    Activity::tell([$t->assignee], 'task.due_soon', "“{$t->title}” is due {$when}.", route('tasks.show', $t, false));
                }
            });

        $overdue = Task::where('status', '!=', 'done')->whereDate('due_date', '<', $today)->count();
        if ($overdue > 0) {
            Activity::tell(User::active()->admins()->get(), 'task.overdue', "{$overdue} task".($overdue > 1 ? 's are' : ' is').' overdue.', '/tasks');
        }

        $this->info('Reminders sent.');

        return self::SUCCESS;
    }
}
