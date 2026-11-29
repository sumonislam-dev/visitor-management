<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Stores visitor webcam photos in private storage (storage/app/visitor-photos),
 * not under public/, so they are only served to logged-in users via
 * VisitorController@photo.
 */
class VisitorPhotoService
{
    public const DIRECTORY = 'visitor-photos';

    private const DISK = 'local';

    /**
     * Save a base64 data URI (data:image/png|jpeg;base64,...) as a compressed JPEG.
     * Returns the stored path, or null if the photo could not be saved.
     */
    public function store(string $dataUri, string $visitorName): ?string
    {
        try {
            $base64 = Str::after($dataUri, ';base64,');
            $binary = base64_decode($base64, true);
            if ($binary === false || $binary === '') {
                throw new \RuntimeException('Invalid base64 image data');
            }

            return $this->put($binary, $visitorName);
        } catch (\Throwable $e) {
            Log::error('Visitor photo could not be saved: ' . $e->getMessage(), ['visitor' => $visitorName]);

            return null;
        }
    }

    /**
     * Save raw image bytes (any format GD can read) as a compressed JPEG.
     */
    public function put(string $binary, string $visitorName): string
    {
        // Shrink large images (never enlarge) and re-encode: this also strips anything that isn't image data
        $image = (new ImageManager(new Driver()))->read($binary)->scaleDown(width: 640);

        $path = self::DIRECTORY . '/' . Str::slug($visitorName ?: 'visitor') . '-' . now()->format('YmdHis') . '-' . Str::lower(Str::random(6)) . '.jpg';

        if (!Storage::disk(self::DISK)->put($path, (string) $image->toJpeg(80))) {
            throw new \RuntimeException("Could not write {$path}");
        }

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($this->isPrivate($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    public function isPrivate(?string $path): bool
    {
        return is_string($path) && str_starts_with($path, self::DIRECTORY . '/');
    }

    public function exists(?string $path): bool
    {
        return $this->isPrivate($path) && Storage::disk(self::DISK)->exists($path);
    }

    public function response(string $path)
    {
        return Storage::disk(self::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
