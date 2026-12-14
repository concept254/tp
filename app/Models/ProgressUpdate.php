<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgressUpdate extends Model
{
    protected $fillable = ['task_id', 'user_id', 'note', 'hours', 'work_date'];

    protected $casts = ['work_date' => 'date', 'hours' => 'float'];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable')->latest();
    }

    public function toPortal(): array
    {
        return [
            'id' => $this->id,
            'note' => $this->note,
            'hours' => $this->hours,
            'work_date' => $this->work_date->toDateString(),
            'created_at' => $this->created_at?->toIso8601String(),
            'user' => $this->user ? ['id' => $this->user->id, 'name' => $this->user->name, 'avatar_url' => $this->user->avatar_url] : null,
            'attachments' => $this->attachments->map->toPortal()->values(),
        ];
    }
}
