<?php

namespace App\Services;

use App\Models\PropertyMedia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;

/**
 * Media pipeline: store original, then generate thumb (400px), card (800px),
 * detail (1600px) WebP variants. Orphans are cleaned by the scheduler.
 */
class MediaService
{
    public const VARIANTS = [
        'thumb' => 400,
        'card' => 800,
        'detail' => 1600,
    ];

    public function storeImage(UploadedFile $file, string $folder): array
    {
        $name = bin2hex(random_bytes(16));

        // Original (jpg for compactness)
        $manager = new ImageManager(new GdDriver());
        $image = $manager->read($file->getRealPath());
        $width = $image->width();
        $height = $image->height();

        $origPath = "{$folder}/{$name}_orig.jpg";
        Storage::disk('public')->put($origPath, (string) $image->toJpeg(85));

        // Variants
        $variants = [];
        foreach (self::VARIANTS as $key => $max) {
            if ($width <= $max && $key !== 'thumb') {
                $variants[$key] = $origPath; // small images: reuse original
                continue;
            }
            $v = $manager->read($file->getRealPath());
            $v->scale(width: $max);
            $path = "{$folder}/{$name}_{$key}.webp";
            Storage::disk('public')->put($path, (string) $v->toWebp(80));
            $variants[$key] = $path;
        }

        return [
            'disk_path' => $origPath,
            'width' => $width,
            'height' => $height,
            'variants' => $variants,
        ];
    }

    public function storeVideo(UploadedFile $file, string $folder): array
    {
        $name = bin2hex(random_bytes(16)) . '.' . strtolower($file->getClientOriginalExtension());
        $path = $file->storeAs($folder, $name, 'public');

        return ['disk_path' => $path];
    }

    public function deleteAll(PropertyMedia $media): void
    {
        $paths = [$media->disk_path];
        foreach (self::VARIANTS as $key => $_) {
            $paths[] = preg_replace('/_orig\.(jpg|jpeg|png|webp)$/', "_{$key}.webp", $media->disk_path);
        }
        Storage::disk('public')->delete(array_unique($paths));
        $media->delete();
    }

    /** Remove uploaded media that was never attached to a property (older than 1 day). */
    public function cleanupOrphans(): int
    {
        $orphans = PropertyMedia::whereNull('property_id')
            ->where('created_at', '<', now()->subDay())
            ->get();

        foreach ($orphans as $m) {
            $this->deleteAll($m);
        }

        return $orphans->count();
    }
}
