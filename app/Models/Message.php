<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Message extends Model
{
    protected $fillable = ['sender_id', 'recipient_id', 'body', 'read_at'];

    protected $casts = ['read_at' => 'datetime'];

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function toPortal(int $viewerId): array
    {
        return [
            'id' => $this->id,
            'body' => $this->body,
            'mine' => $this->sender_id === $viewerId,
            'created_at' => $this->created_at?->toIso8601String(),
            'sender' => ['id' => $this->sender_id, 'name' => $this->sender?->name, 'avatar_url' => $this->sender?->avatar_url],
        ];
    }
}
