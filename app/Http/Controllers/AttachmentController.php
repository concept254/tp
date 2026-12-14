<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\ProgressUpdate;
use App\Models\Task;
use App\Support\Activity;
use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'type' => ['required', 'in:project,task,update'],
            'id' => ['required', 'integer'],
            'files' => ['required', 'array', 'min:1', 'max:10'],
        ] + Uploads::rules());

        [$owner, $label, $url] = match ($request->input('type')) {
            'project' => (function () use ($user, $request) {
                $p = Project::visibleTo($user)->findOrFail($request->integer('id'));
                return [$p, "the project “{$p->name}”", route('projects.show', $p, false)];
            })(),
            'task' => (function () use ($user, $request) {
                $t = Task::visibleTo($user)->findOrFail($request->integer('id'));
                return [$t, "the task “{$t->title}”", route('tasks.show', $t, false)];
            })(),
            'update' => (function () use ($user, $request) {
                $u = ProgressUpdate::findOrFail($request->integer('id'));
                $t = Task::visibleTo($user)->findOrFail($u->task_id);
                abort_unless($u->user_id === $user->id || $user->isAdmin(), 403);
                return [$u, "a progress note on “{$t->title}”", route('tasks.show', $t, false)];
            })(),
        };

        $saved = Uploads::save($request->file('files'), $owner, $user);
        $n = $saved->count();
        Activity::log($user, 'file.uploaded', "uploaded {$n} file".($n > 1 ? 's' : '')." to {$label}", $owner, $url);

        return response()->json(['attachments' => $owner->attachments()->with('user')->get()->map->toPortal()->values()]);
    }

    public function show(Request $request, int $attachment)
    {
        $a = Attachment::with('attachable')->findOrFail($attachment);
        abort_unless($a->canBeSeenBy($request->user()), 404);
        abort_unless(Storage::disk('local')->exists($a->path), 404);

        $inline = $a->is_image || $a->mime === 'application/pdf';
        $headers = ['Content-Type' => $a->mime ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff'];
        $disposition = ($inline && ! $request->boolean('download')) ? 'inline' : 'attachment';

        return Storage::disk('local')->response($a->path, $a->original_name, $headers, $disposition);
    }

    public function destroy(Request $request, int $attachment)
    {
        abort_unless($request->user()->isSuperAdmin(), 403, 'Only the super admin can delete documents.');
        $a = Attachment::with('attachable')->findOrFail($attachment);
        $owner = $a->attachable;
        $a->deleteFile();
        $a->delete();
        Activity::log($request->user(), 'file.deleted', "deleted the file “{$a->original_name}”");

        return response()->json(['attachments' => $owner ? $owner->attachments()->with('user')->get()->map->toPortal()->values() : []]);
    }
}
