<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MessageController extends Controller
{
    public static function unreadCounts(User $user): array
    {
        $dm = Message::where('recipient_id', $user->id)->whereNull('read_at')->count();
        $team = Message::whereNull('recipient_id')->where('sender_id', '!=', $user->id)
            ->when($user->team_read_at, fn ($q) => $q->where('created_at', '>', $user->team_read_at))->count();

        return ['dm' => $dm, 'team' => $team, 'total' => $dm + $team];
    }

    public function index(Request $request)
    {
        $me = $request->user();
        $unread = Message::where('recipient_id', $me->id)->whereNull('read_at')
            ->selectRaw('sender_id, count(*) as c')->groupBy('sender_id')->pluck('c', 'sender_id');

        $recent = Message::whereNotNull('recipient_id')
            ->where(fn ($q) => $q->where('sender_id', $me->id)->orWhere('recipient_id', $me->id))
            ->latest('id')->limit(300)->get();
        $last = [];
        foreach ($recent as $m) {
            $peer = $m->sender_id === $me->id ? $m->recipient_id : $m->sender_id;
            $last[$peer] ??= $m;
        }

        $contacts = User::active()->where('id', '!=', $me->id)->orderBy('name')->get()->map(fn (User $u) => $u->toPortal() + [
            'unread' => (int) ($unread[$u->id] ?? 0),
            'last_message' => isset($last[$u->id]) ? mb_strimwidth($last[$u->id]->body, 0, 60, '…') : null,
            'last_at' => isset($last[$u->id]) ? $last[$u->id]->created_at->toIso8601String() : null,
        ])->sortByDesc(fn ($c) => $c['last_at'] ?? '')->values();

        $teamLast = Message::whereNull('recipient_id')->latest('id')->first();

        return Inertia::render('Messages/Index', [
            'contacts' => $contacts,
            'team' => [
                'unread' => self::unreadCounts($me)['team'],
                'last_message' => $teamLast ? mb_strimwidth($teamLast->body, 0, 60, '…') : null,
                'last_at' => $teamLast?->created_at->toIso8601String(),
            ],
            'open' => $request->query('with'),
        ]);
    }

    public function thread(Request $request)
    {
        $me = $request->user();
        $with = $request->query('with', 'team');
        $after = $request->integer('after');

        $q = Message::with('sender:id,name,avatar_path');
        if ($with === 'team') {
            $q->whereNull('recipient_id');
        } else {
            $peer = User::active()->findOrFail((int) $with);
            $q->where(fn ($q) => $q->where(fn ($x) => $x->where('sender_id', $me->id)->where('recipient_id', $peer->id))
                ->orWhere(fn ($x) => $x->where('sender_id', $peer->id)->where('recipient_id', $me->id)));
        }

        $messages = $after
            ? $q->where('id', '>', $after)->orderBy('id')->limit(100)->get()
            : $q->latest('id')->limit(60)->get()->reverse()->values();

        if ($with === 'team') {
            $me->forceFill(['team_read_at' => now()])->saveQuietly();
        } else {
            Message::where('sender_id', $peer->id)->where('recipient_id', $me->id)->whereNull('read_at')->update(['read_at' => now()]);
        }

        return response()->json(['messages' => $messages->map(fn ($m) => $m->toPortal($me->id))->values()]);
    }

    public function store(Request $request)
    {
        $me = $request->user();
        $data = $request->validate(['to' => ['required'], 'body' => ['required', 'string', 'max:4000']]);

        $recipient = null;
        if ($data['to'] !== 'team') {
            $recipient = User::active()->where('id', '!=', $me->id)->findOrFail((int) $data['to']);
        }

        $message = Message::create(['sender_id' => $me->id, 'recipient_id' => $recipient?->id, 'body' => trim($data['body'])]);
        $message->load('sender:id,name,avatar_path');

        return response()->json(['message' => $message->toPortal($me->id)]);
    }
}
