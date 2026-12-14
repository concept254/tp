<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;

class NotificationController extends Controller
{
    private function shape(DatabaseNotification $n): array
    {
        return [
            'id' => $n->id,
            'action' => $n->data['action'] ?? 'info',
            'message' => $n->data['message'] ?? '',
            'url' => $n->data['url'] ?? null,
            'read' => $n->read_at !== null,
            'created_at' => $n->created_at->toIso8601String(),
        ];
    }

    public function index(Request $request)
    {
        $page = $request->user()->notifications()->paginate(25)->through(fn ($n) => $this->shape($n));

        return Inertia::render('Notifications/Index', ['notifications' => $page, 'unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function feed(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'items' => $user->notifications()->limit(10)->get()->map(fn ($n) => $this->shape($n))->values(),
            'unread' => $user->unreadNotifications()->count(),
        ]);
    }

    public function read(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->first()?->markAsRead();

        return response()->json(['unread' => $request->user()->unreadNotifications()->count()]);
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return $request->header('X-Inertia') ? back() : response()->json(['unread' => 0]);
    }
}
