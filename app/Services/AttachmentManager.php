<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AttachmentManager
{
    public const MAX_FILES = 5;

    public const MAX_BYTES = 10485760;

    private const MIME_EXTENSIONS = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /** @param array<int, UploadedFile> $files */
    public function store(Model $attachable, array $files, User $user, string $purpose = 'attachment'): void
    {
        if ($files === []) {
            return;
        }

        abort_unless(in_array($purpose, ['attachment', 'cover'], true), 422);
        abort_unless($user->is_active, 403);
        $attachable = $attachable->newQuery()->whereKey($attachable->getKey())->lockForUpdate()->firstOrFail();
        abort_unless($attachable->getAttribute('redacted_at') === null, 403);
        $existing = $attachable->attachments()->whereNull('revoked_at')->where('purpose', $purpose)->count();
        $maxFiles = $purpose === 'cover' ? 1 : self::MAX_FILES;
        if ($existing + count($files) > $maxFiles) {
            throw ValidationException::withMessages(['files' => 'แนบไฟล์ได้ไม่เกิน 5 ไฟล์ต่อรายการ']);
        }

        $paths = [];

        try {
            foreach ($files as $file) {
                $mime = $file->getMimeType();
                $size = $file->getSize();

                if (! $file->isValid() || ! isset(self::MIME_EXTENSIONS[$mime]) || $size === false || $size > self::MAX_BYTES) {
                    throw ValidationException::withMessages([
                        'files' => 'รองรับเฉพาะ PDF, JPEG และ PNG ขนาดไม่เกิน 10 MB ต่อไฟล์',
                    ]);
                }

                $path = 'attachments/'.Str::lower(class_basename($attachable)).'/'.$attachable->getKey().'/'.Str::uuid().'.'.self::MIME_EXTENSIONS[$mime];
                $stored = Storage::disk('local')->putFileAs(dirname($path), $file, basename($path));

                if ($stored === false) {
                    throw ValidationException::withMessages(['files' => 'ไม่สามารถบันทึกไฟล์ได้']);
                }

                $paths[] = $stored;
                $attachable->attachments()->create([
                    'uploaded_by' => $user->id,
                    'disk' => 'local',
                    'path' => $stored,
                    'original_name' => Str::limit(basename($file->getClientOriginalName()), 255, ''),
                    'mime_type' => $mime,
                    'size' => $size,
                    'sha256' => hash_file('sha256', $file->getRealPath()),
                    'purpose' => $purpose,
                ]);
            }
        } catch (\Throwable $exception) {
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }
    }

    /** @param array<int, UploadedFile> $files */
    public function rules(string $field = 'files'): array
    {
        return [
            $field => ['nullable', 'array', 'max:'.self::MAX_FILES],
            $field.'.*' => ['file', 'max:10240', 'mimetypes:application/pdf,image/jpeg,image/png'],
        ];
    }
}
