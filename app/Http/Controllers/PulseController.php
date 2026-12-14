<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PulseController extends Controller
{
    /** Polled every ~15s by the layout: badge counts only, very cheap. */
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $m = MessageController::unreadCounts($user);

        return response()->json([
            'notifications' => $user->unreadNotifications()->count(),
            'messages' => $m['total'],
            'team' => $m['team'],
        ]);
    }
}
