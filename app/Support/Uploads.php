<?php

namespace App\Support;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;

class Uploads
{
    public const BLOCKED = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'jar', 'msi', 'com', 'scr', 'vbs', 'htaccess'];

    public static function rules(string $field = 'files'): array
    {
        return [
            $field => ['nullable', 'array', 'max:10'],
            "$field.*" => ['file', 'max:25600', function ($attr, $file, $fail) {
                if ($file instanceof UploadedFile && in_array(strtolower($file->getClientOriginalExtension()), self::BLOCKED, true)) {
                    $fail('This file type is not allowed.');
                }
            }],
        ];
    }

    /** @return \Illuminate\Support\Collection<int, Attachment> */
    public static function save(array $files, Model $owner, User $user)
    {
        $saved = collect();
        foreach ($files as $file) {
            $path = $file->store('attachments/'.date('Y/m'), 'local');
            $saved->push($owner->attachments()->create([
                'user_id' => $user->id,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => $file->getClientMimeType(),
                'size' => $file->getSize(),
            ]));
        }

        return $saved;
    }
}
