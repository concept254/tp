<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Milestone extends Model
{
    protected $fillable = ['task_id', 'title', 'due_date', 'is_done', 'done_at', 'done_by', 'position'];

    protected $casts = ['due_date' => 'date', 'is_done' => 'boolean', 'done_at' => 'datetime'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function toPortal(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'due_date' => $this->due_date?->toDateString(),
            'is_done' => $this->is_done,
            'done_at' => $this->done_at?->toIso8601String(),
        ];
    }
}
