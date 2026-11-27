<?php

namespace App\Http\Controllers;

use App\Models\Property;

/**
 * Server-rendered meta shell for SEO (R-07): crawlers hitting SPA routes get
 * proper title/description/OG/JSON-LD injected into the SPA shell.
 */
class SeoMetaController extends Controller
{
    public function property(string $citySlug, string $slugAndId)
    {
        $id = (int) substr($slugAndId, strrpos($slugAndId, '-') + 1);
        $p = Property::public()->with(['city', 'locality', 'category', 'coverMedia'])->find($id);

        abort_unless($p, 404);

        $title = $p->title . ' | 100Acres';
        $desc = \Illuminate\Support\Str::limit(strip_tags($p->description ?? $p->title), 160);
        $image = $p->coverMedia ? asset('storage/' . $p->coverMedia->disk_path) : null;
        $url = url("/property/{$p->city->slug}/{$p->slug}-{$p->id}");

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $p->title,
            'url' => $url,
            'description' => $desc,
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) $p->price,
                'priceCurrency' => 'INR',
            ],
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $p->locality?->name,
                'addressRegion' => $p->city?->name,
                'postalCode' => $p->pincode,
                'addressCountry' => 'IN',
            ],
        ];

        return $this->meta($title, $desc, $image, $url, $jsonLd);
    }

    public function place(string $stateSlug, string $districtSlug)
    {
        $state = \App\Models\State::where('slug', $stateSlug)->first();
        $district = $state
            ? \App\Models\District::where('state_id', $state->id)->where('slug', $districtSlug)->first()
            : null;

        abort_unless($state && $district, 404);

        $title = "Property for Sale & Rent in {$district->name}, {$state->name} | 100Acres";
        $desc = "Flats, houses, plots, shops and PGs for sale & rent in {$district->name}, {$state->name}. Verified listings from real owners and agents on 100Acres.";
        $url = url("/in/{$stateSlug}/{$districtSlug}");

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => "Properties in {$district->name}, {$state->name}",
            'url' => $url,
        ];

        return $this->meta($title, $desc, null, $url, $jsonLd);
    }

    public function home()
    {
        return $this->meta(
            '100Acres — Properties for Sale & Rent Across India',
            'Buy, rent or discover PG accommodations in every state and district of India. Verified listings from real owners, agents and builders.',
            null,
            url('/'),
            null
        );
    }

    private function meta(string $title, string $desc, ?string $image, string $url, ?array $jsonLd)
    {
        // Replace the Vite shell's default <title> rather than adding a second one
        $tags = '<title>' . e($title) . '</title>';
        $tags .= "\n<meta name=\"description\" content=\"" . e($desc) . "\">";
        $tags .= "\n<link rel=\"canonical\" href=\"" . e($url) . "\">";
        $tags .= "\n<meta property=\"og:title\" content=\"" . e($title) . "\">";
        $tags .= "\n<meta property=\"og:description\" content=\"" . e($desc) . "\">";
        $tags .= "\n<meta property=\"og:url\" content=\"" . e($url) . "\">";
        if ($image) {
            $tags .= "\n<meta property=\"og:image\" content=\"" . e($image) . "\">";
        }

        if ($jsonLd) {
            $jsonFlags = JSON_UNESCAPED_SLASHES
                | JSON_HEX_TAG
                | JSON_HEX_AMP
                | JSON_HEX_APOS
                | JSON_HEX_QUOT
                | JSON_THROW_ON_ERROR;
            $tags .= "\n<script type=\"application/ld+json\">" . json_encode($jsonLd, $jsonFlags) . '</script>';
        }

        // Inject into the SPA shell: swap the shell's <title>…</title> and
        // insert the rest right after it.
        $shellPath = public_path('spa/index.html');
        $shell = file_get_contents(file_exists($shellPath) ? $shellPath : public_path('index.html'));
        $html = preg_replace('/<title>.*?<\/title>/s', $tags, $shell, 1);

        // Assets live under /spa/; rewrite so deep routes resolve them
        $html = str_replace('src="/', 'src="/spa/', $html);
        $html = str_replace('href="/', 'href="/spa/', $html);

        return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
    }
}
