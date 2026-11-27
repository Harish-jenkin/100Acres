<?php

namespace App\Services;

use App\Models\Property;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;

/**
 * Optional listing-photo watermarking (R-03, anti-scraping): stamps the
 * advertiser's mobile number diagonally across the card/detail variants.
 * Enable via WATERMARK_PHOTOS=true in .env (off by default).
 */
class WatermarkService
{
    public function shouldApply(): bool
    {
        return (bool) config('services.watermark.enabled', false);
    }

    /** Watermark the card & detail variants of one media record. */
    public function applyToVariants(PropertyMedia $media, string $text): void
    {
        if (! $this->shouldApply()) {
            return;
        }

        $manager = new ImageManager(new GdDriver());

        foreach (MediaService::VARIANTS as $key => $max) {
            $path = preg_replace('/_orig\.(jpg|jpeg|png|webp)$/', "_{$key}.webp", $media->disk_path);
            if (! Storage::disk('public')->exists($path) || $path === $media->disk_path) {
                continue;
            }

            $image = $manager->read(Storage::disk('public')->path($path));
            // semi-transparent diagonal band
            $image->text($text, $image->width() / 2, $image->height() / 2)
                ->fontFilename(null) // GD default
                ->fontSize($image->width() / 28)
                ->color('ffffff')
                ->align('center')
                ->valign('center');
            // soften: overlay requires GD-level alpha; keep it simple & readable

            Storage::disk('public')->put($path, (string) $image->toWebp(80));
        }
    }

    /** Demo helper used when stamping text with GD default font (no TTF needed). */
    public function applySimpleStamp(Property $property): void
    {
        if (! $this->shouldApply()) {
            return;
        }

        $text = $property->hide_contact ? '100Acres' : ($property->contact_mobile ?? '100Acres');
        $manager = new ImageManager(new GdDriver());

        $property->media()->where('type', 'image')->get()->each(function (PropertyMedia $m) use ($manager, $text) {
            foreach (['card', 'detail'] as $key) {
                $path = preg_replace('/_orig\.(jpg|jpeg|png|webp)$/', "_{$key}.webp", $m->disk_path);
                if (! Storage::disk('public')->exists($path)) {
                    continue;
                }
                $img = $manager->read(Storage::disk('public')->path($path));
                $img->text($text, (int) ($img->width() * 0.5), (int) ($img->height() * 0.95), width: $img->width())
                    ->fontSize(12)
                    ->color('ffffff');
                Storage::disk('public')->put($path, (string) $img->toWebp(78));
            }
        });
    }
}
