<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLES = ['super_admin', 'admin', 'employee'];

    protected $fillable = [
        'name', 'email', 'password', 'role', 'is_active', 'job_title', 'phone',
        'avatar_path', 'must_change_password', 'last_seen_at', 'team_read_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'last_seen_at' => 'datetime',
            'team_read_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, ['super_admin', 'admin'], true);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }

    public function scopeAdmins($q)
    {
        return $q->whereIn('role', ['super_admin', 'admin']);
    }

    public function assignedTasks()
    {
        return $this->hasMany(Task::class, 'assignee_id');
    }

    public function projects()
    {
        return $this->belongsToMany(Project::class);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? route('profile.avatar', ['user' => $this->id, 'v' => md5($this->avatar_path)]) : null;
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at && $this->last_seen_at->gt(now()->subMinutes(3));
    }

    /** Safe shape for the front end. */
    public function toPortal(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'role' => $this->role,
            'job_title' => $this->job_title,
            'phone' => $this->phone,
            'avatar_url' => $this->avatar_url,
            'is_active' => $this->is_active,
            'is_online' => $this->is_online,
            'is_admin' => $this->isAdmin(),
            'is_super_admin' => $this->isSuperAdmin(),
        ];
    }

    public function deleteAvatarFile(): void
    {
        if ($this->avatar_path) {
            Storage::disk('local')->delete($this->avatar_path);
        }
    }
}
