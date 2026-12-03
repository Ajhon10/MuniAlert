<?php

namespace App\Services;

use App\Models\HazardPhoto;
use Illuminate\Support\Facades\Storage;

class PublicIncidentPhoto
{
    public function thumbnail(HazardPhoto $photo)
    {
        abort_unless($photo->canPreviewOnMap(), 404);
        $stream = Storage::disk($photo->disk)->readStream($photo->path);
        abort_unless(is_resource($stream), 404);
        try {
            $bytes = stream_get_contents($stream, 1024 * 1024 + 1);
        } finally {
            fclose($stream);
        }
        abort_unless(is_string($bytes) && strlen($bytes) <= 1024 * 1024, 404);
        $size = @getimagesizefromstring($bytes);
        abort_unless($size && max($size[0], $size[1]) <= 1920, 404);
        $source = @imagecreatefromstring($bytes);
        abort_unless($source, 404);
        $scale = min(1, 480 / max($size[0], $size[1]));
        $thumbnail = imagescale($source, max(1, (int) round($size[0] * $scale)), max(1, (int) round($size[1] * $scale)));
        abort_unless($thumbnail, 503, 'The incident thumbnail is unavailable.');
        ob_start();
        try {
            $encoded = imagewebp($thumbnail, null, 78);
            $body = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        abort_unless($encoded && $body, 503, 'The incident thumbnail is unavailable.');

        return response($body, 200, [
            'Content-Type' => 'image/webp', 'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff', 'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
