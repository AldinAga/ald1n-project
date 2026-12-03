<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\UploadedFile;

/** Extension for a stored upload, taken from the content-detected MIME and never from the client file name or client MIME. */
final class UploadExtension
{
    private const BY_MIME = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

    /** @return string|null jpg, png, webp or pdf; null when the detected content type is not allowed */
    public static function fromContent(UploadedFile $file): ?string
    {
        return self::BY_MIME[strtolower((string) $file->getMimeType())] ?? null;
    }
}
