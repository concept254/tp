<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\PortalNotification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Notification;

class Activity
{
    /**
     * Record what a user did and notify every active admin (except the actor).
     * $alsoNotify: extra users (e.g. a newly assigned employee) who should be told.
     */
    public static function log(User $actor, string $action, string $description, ?Model $subject = null, ?string $url = null, iterable $alsoNotify = []): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'description' => $description,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'url' => $url,
        ]);

        $recipients = User::active()->admins()->where('id', '!=', $actor->id)->get();
        foreach ($alsoNotify as $user) {
            if ($user && $user->id !== $actor->id && $user->is_active) {
                $recipients->push($user);
            }
        }

        $recipients = $recipients->unique('id');
        if ($recipients->isNotEmpty()) {
            Notification::send($recipients, new PortalNotification($action, "{$actor->name} {$description}", $url, $actor->name));
        }
    }

    /** Tell specific people something without logging it (reminders, assignments). */
    public static function tell(iterable $users, string $action, string $message, ?string $url = null): void
    {
        Notification::send($users, new PortalNotification($action, $message, $url, null));
    }
}
