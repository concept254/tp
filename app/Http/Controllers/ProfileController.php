<?php

namespace App\Http\Controllers;

use App\Models\ProgressUpdate;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user();
        $mine = Task::where('assignee_id', $user->id);

        return Inertia::render('Profile/Edit', [
            'profile' => $user->toPortal() + ['joined' => $user->created_at?->toDateString(), 'must_change_password' => $user->must_change_password],
            'stats' => [
                'open' => (clone $mine)->where('status', '!=', 'done')->count(),
                'done' => (clone $mine)->where('status', 'done')->count(),
                'updates' => ProgressUpdate::where('user_id', $user->id)->count(),
                'hours' => (float) ProgressUpdate::where('user_id', $user->id)->sum('hours'),
            ],
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Profile saved.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $request->user()->update(['password' => $data['password'], 'must_change_password' => false]);

        return back()->with('success', 'Password changed.');
    }

    public function avatarStore(Request $request)
    {
        $request->validate(['avatar' => ['required', 'image', 'max:4096']]);
        $user = $request->user();
        $user->deleteAvatarFile();
        $user->update(['avatar_path' => $request->file('avatar')->store('avatars', 'local')]);

        return back()->with('success', 'Photo updated.');
    }

    public function avatar(User $user)
    {
        abort_unless($user->avatar_path && Storage::disk('local')->exists($user->avatar_path), 404);

        return Storage::disk('local')->response($user->avatar_path, null, ['Cache-Control' => 'private, max-age=86400']);
    }
}
