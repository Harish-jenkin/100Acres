<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Locality;
use App\Models\Property;
use Illuminate\Http\Response;

/** SEO: sitemap.xml covering static pages, cities, localities and live listings. */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        // Static
        $urls[] = ['loc' => url('/'), 'changefreq' => 'daily', 'priority' => '1.0'];
        foreach (['buy', 'rent', 'pg', 'commercial'] as $intent) {
            $urls[] = ['loc' => url("/{$intent}"), 'changefreq' => 'daily', 'priority' => '0.9'];
        }

        // States & district landing pages
        foreach (\App\Models\State::where('is_active', true)->with('districts')->get() as $st) {
            foreach ($st->districts as $dg) {
                $urls[] = ['loc' => url("/in/{$st->slug}/{$dg->slug}"), 'changefreq' => 'weekly', 'priority' => '0.7'];
            }
        }

        // Cities & localities
        foreach (City::where('is_active', true)->get() as $city) {
            foreach (['buy', 'rent', 'pg', 'commercial'] as $intent) {
                $urls[] = ['loc' => url("/{$intent}?city_id={$city->id}"), 'changefreq' => 'daily', 'priority' => '0.7'];
            }
            foreach ($city->localities()->where('is_active', true)->get() as $loc) {
                $urls[] = ['loc' => url("/buy?city_id={$city->id}&locality_ids[]={$loc->id}"), 'changefreq' => 'weekly', 'priority' => '0.6'];
            }
        }

        // Live listings
        Property::public()->chunk(500, function ($rows) use (&$urls) {
            foreach ($rows as $p) {
                $urls[] = [
                    'loc' => url("/property/{$p->city->slug}/{$p->slug}-{$p->id}"),
                    'lastmod' => optional($p->updated_at)->toDateString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n    <loc>{$u['loc']}</loc>\n";
            if (! empty($u['lastmod'])) {
                $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
            }
            $xml .= '    <changefreq>' . ($u['changefreq'] ?? 'weekly') . "</changefreq>\n";
            $xml .= '    <priority>' . ($u['priority'] ?? '0.5') . "</priority>\n  </url>\n";
        }
        $xml .= '</urlset>';

        return response($xml, 200, ['Content-Type' => 'application/xml']);
    }
}
