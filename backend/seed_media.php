<?php
/** Generate demo property placeholder images (GD) + attach in DB. */

require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Storage;
use App\Models\Property;
use App\Models\PropertyMedia;

$themes = [
    [[11, 94, 215], 'Apartment'],
    [[8, 66, 152], 'House'],
    [[16, 122, 87], 'Plot'],
    [[180, 83, 9], 'Villa'],
    [[107, 33, 168], 'Office'],
    [[190, 24, 93], 'Shop'],
];

foreach (Property::all() as $i => $p) {
    if ($p->media()->exists()) continue;
    [$rgb, $label] = $themes[$i % count($themes)];
    $n = random_int(2, 3);
    $first = null;
    for ($k = 0; $k < $n; $k++) {
        $im = imagecreatetruecolor(800, 600);
        $bg = imagecolorallocate($im, $rgb[0] + $k * 18, $rgb[1] + $k * 18, $rgb[2] + $k * 18);
        imagefill($im, 0, 0, $bg);
        $white = imagecolorallocate($im, 255, 255, 255);
        imagestring($im, 5, 320, 270, $label . ' #' . ($k + 1), $white);
        imagestring($im, 3, 340, 300, '100Acres demo', $white);

        $name = 'media/property/demo/' . $p->id . '_' . $k . '.jpg';
        ob_start();
        imagejpeg($im, null, 82);
        $data = ob_get_clean();
        imagedestroy($im);
        Storage::disk('public')->put($name, $data);

        $m = PropertyMedia::create([
            'property_id' => $p->id,
            'type' => 'image',
            'disk_path' => $name,
            'original_name' => basename($name),
            'mime' => 'image/jpeg',
            'size_kb' => (int) (strlen($data) / 1024),
            'width' => 800,
            'height' => 600,
            'sort_order' => $k,
            'is_cover' => $k === 0,
            'alt_text' => $p->title,
        ]);
        $first ??= $m;
    }
    echo "media for property {$p->id}\n";
}
echo "done\n";
