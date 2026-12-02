<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicStorageAssetController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $segments = explode('/', $path);
        $directory = array_shift($segments);
        $allowedDirectories = ['avatars', 'beranda', 'qr', 'qrcodes', 'qrcodes-boks'];

        if (
            ! in_array($directory, $allowedDirectories, true)
            || $segments === []
            || collect($segments)->contains(fn (string $segment): bool => $segment === ''
                || in_array($segment, ['.', '..'], true)
                || preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9._-]*\z/', $segment) !== 1)
        ) {
            abort(404);
        }

        if ($directory === 'avatars' && ! auth()->check()) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($path)) {
            abort(404);
        }

        $mimeType = $disk->mimeType($path) ?: 'application/octet-stream';
        if (! str_starts_with($mimeType, 'image/')) {
            abort(404);
        }

        $stream = $disk->readStream($path);
        if (! is_resource($stream)) {
            throw new RuntimeException("Unable to read public image asset: {$path}");
        }

        $headers = [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'public, max-age=3600',
        ];

        if (strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'svg') {
            $headers['Content-Security-Policy'] = "default-src 'none'; style-src 'unsafe-inline'; sandbox";
        }

        return response()->stream(static function () use ($stream): void {
            try {
                fpassthru($stream);
            } finally {
                fclose($stream);
            }
        }, 200, $headers);
    }
}
