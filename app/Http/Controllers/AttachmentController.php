<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Support\AttachmentAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AttachmentController extends Controller
{
    public function show(Request $request, Attachment $attachment)
    {
        $user = $request->user()?->fresh();
        abort_unless($user && AttachmentAccess::canView($attachment, $user), 403);

        $disk = Storage::disk($attachment->disk);
        abort_unless($disk->exists($attachment->path), 404);

        $path = $disk->path($attachment->path);
        $headers = ['Content-Type' => $attachment->mime_type, 'X-Content-Type-Options' => 'nosniff'];

        return $request->boolean('download')
            ? response()->download($path, $attachment->original_name, $headers)
            : response()->file($path, $headers);
    }
}
