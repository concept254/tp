<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    protected $fillable = ['name', 'description', 'status', 'priority', 'color', 'start_date', 'due_date', 'created_by'];

    protected $casts = ['start_date' => 'date', 'due_date' => 'date'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function members()
    {
        return $this->belongsToMany(User::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    public function scopeVisibleTo($q, User $user)
    {
        if ($user->isAdmin()) {
            return $q;
        }

        return $q->where(function ($q) use ($user) {
            $q->where('created_by', $user->id)
                ->orWhereIn('id', fn ($s) => $s->select('project_id')->from('project_user')->where('user_id', $user->id))
                ->orWhereIn('id', fn ($s) => $s->select('project_id')->from('tasks')->whereNotNull('project_id')->where('assignee_id', $user->id));
        });
    }

    /** Average of its tasks' progress. Eager-load tasks with milestone counts to avoid extra queries. */
    public function getProgressAttribute(): int
    {
        $tasks = $this->relationLoaded('tasks')
            ? $this->tasks
            : $this->tasks()->withCount(['milestones', 'milestones as done_milestones_count' => fn ($q) => $q->where('is_done', true)])->get();

        if ($tasks->isEmpty()) {
            return $this->status === 'completed' ? 100 : 0;
        }

        return (int) round($tasks->avg('progress'));
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date && $this->status !== 'completed' && $this->due_date->endOfDay()->isPast();
    }
}
