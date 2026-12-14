<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Attachment extends Model
{
    protected $fillable = ['user_id', 'attachable_type', 'attachable_id', 'path', 'original_name', 'mime', 'size'];

    public function attachable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function getIsImageAttribute(): bool
    {
        return str_starts_with((string) $this->mime, 'image/');
    }

    public function canBeSeenBy(User $user): bool
    {
        $target = $this->attachable;

        return match (true) {
            $target instanceof Project => Project::visibleTo($user)->whereKey($target->id)->exists(),
            $target instanceof Task => Task::visibleTo($user)->whereKey($target->id)->exists(),
            $target instanceof ProgressUpdate => Task::visibleTo($user)->whereKey($target->task_id)->exists(),
            default => $user->isAdmin(),
        };
    }

    public function deleteFile(): void
    {
        Storage::disk('local')->delete($this->path);
    }

    public function toPortal(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_name,
            'size' => (int) $this->size,
            'mime' => $this->mime,
            'is_image' => $this->is_image,
            'url' => route('attachments.show', $this->id),
            'uploader' => $this->user?->name,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
