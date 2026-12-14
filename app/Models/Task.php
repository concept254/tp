<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    public const STATUSES = ['todo', 'in_progress', 'review', 'done'];
    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];

    protected $fillable = ['project_id', 'title', 'description', 'status', 'priority', 'due_date', 'assignee_id', 'created_by', 'completed_at'];

    protected $casts = ['due_date' => 'date', 'completed_at' => 'datetime'];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function milestones()
    {
        return $this->hasMany(Milestone::class)->orderBy('position')->orderBy('id');
    }

    public function updates()
    {
        return $this->hasMany(ProgressUpdate::class)->latest('work_date')->latest('id');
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
            $q->where('assignee_id', $user->id)
                ->orWhere('created_by', $user->id)
                ->orWhereIn('project_id', fn ($s) => $s->select('project_id')->from('project_user')->where('user_id', $user->id));
        });
    }

    public function scopeWithProgress($q)
    {
        return $q->withCount(['milestones', 'milestones as done_milestones_count' => fn ($q) => $q->where('is_done', true)]);
    }

    /** % progress: driven by milestones; falls back to status when a task has none. */
    public function getProgressAttribute(): int
    {
        if ($this->status === 'done') {
            return 100;
        }

        if ($this->relationLoaded('milestones')) {
            $total = $this->milestones->count();
            $done = $this->milestones->where('is_done', true)->count();
        } else {
            $total = $this->milestones_count ?? $this->milestones()->count();
            $done = $this->done_milestones_count ?? $this->milestones()->where('is_done', true)->count();
        }

        if ($total > 0) {
            return (int) round($done / $total * 100);
        }

        return match ($this->status) {
            'review' => 90,
            'in_progress' => 25,
            default => 0,
        };
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->due_date && $this->status !== 'done' && $this->due_date->endOfDay()->isPast();
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
        $this->completed_at = $status === 'done' ? ($this->completed_at ?? now()) : null;
        $this->save();
    }

    /** Called after a milestone is toggled: all done -> task done, reopened -> back in progress. */
    public function syncStatusFromMilestones(): void
    {
        $total = $this->milestones()->count();
        if ($total === 0) {
            return;
        }
        $done = $this->milestones()->where('is_done', true)->count();

        if ($done === $total && $this->status !== 'done') {
            $this->setStatus('done');
        } elseif ($done < $total && $this->status === 'done') {
            $this->setStatus('in_progress');
        } elseif ($done > 0 && $this->status === 'todo') {
            $this->setStatus('in_progress');
        }
    }

    public function toCard(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'status' => $this->status,
            'priority' => $this->priority,
            'due_date' => $this->due_date?->toDateString(),
            'is_overdue' => $this->is_overdue,
            'progress' => $this->progress,
            'milestones_count' => $this->milestones_count ?? null,
            'done_milestones_count' => $this->done_milestones_count ?? null,
            'project' => $this->project ? ['id' => $this->project->id, 'name' => $this->project->name, 'color' => $this->project->color] : null,
            'assignee' => $this->assignee ? ['id' => $this->assignee->id, 'name' => $this->assignee->name, 'avatar_url' => $this->assignee->avatar_url] : null,
        ];
    }
}
