<?php

namespace App\Modules\Core\Http\Controllers;

use App\Modules\Core\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttachmentController
{
    public function download(Request $request, Attachment $attachment): StreamedResponse
    {
        $user = $request->user();

        abort_unless($user !== null && $user->can('view', $attachment), 403);

        $disk = Storage::disk('local');

        abort_unless($disk->exists($attachment->path), 404);

        return $disk->download($attachment->path, $attachment->original_name);
    }
}
