<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Stores uploads under public/uploads so they are served directly
 * (on cPanel, public_html/uploads is symlinked to public/uploads).
 *
 * Security: only whitelisted extensions are accepted, the extension is taken
 * from the detected MIME type (never from the client file name), and
 * public/uploads/.htaccess blocks script execution.
 */
class Uploader
{
    public const IMAGE_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

    public const DOC_EXT = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];

    public static function store(UploadedFile $file, string $folder): string
    {
        $ext = strtolower((string) $file->guessExtension());
        $clientExt = strtolower((string) $file->getClientOriginalExtension());
        if ($ext === 'jpeg') {
            $ext = 'jpg';
        }
        // Office files are zip containers; trust the client extension only when it is a known document type.
        if ($ext === 'zip' && in_array($clientExt, ['docx', 'xlsx', 'pptx'], true)) {
            $ext = $clientExt;
        }
        if (! in_array($ext, array_merge(self::IMAGE_EXT, self::DOC_EXT), true)) {
            throw new RuntimeException('File type not allowed.');
        }

        $folder = preg_replace('/[^a-z0-9\-]/', '', strtolower($folder)) ?: 'misc';
        $dir = 'uploads/'.$folder.'/'.now()->format('Y/m');
        File::ensureDirectoryExists(public_path($dir));
        $name = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'file';
        $filename = Str::limit($name, 60, '').'-'.Str::lower(Str::random(10)).'.'.$ext;
        $file->move(public_path($dir), $filename);

        return $dir.'/'.$filename;
    }

    public static function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..') && ! str_starts_with($path, 'uploads/seed/') && ! str_starts_with($path, 'uploads/stock/')) {
            File::delete(public_path($path));
        }
    }
}
