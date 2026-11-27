<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SeoMetaController;
use App\Http\Controllers\SitemapController;

/*
|--------------------------------------------------------------------------
| SEO routes — served by Laravel (R-07), render the SPA shell with meta tags.
| Everything else falls through to the plain SPA shell.
*/

Route::get('/sitemap.xml', [SitemapController::class, 'index']);
Route::get('/property/{citySlug}/{slugAndId}', [SeoMetaController::class, 'property'])
    ->where('slugAndId', '.*');
Route::get('/in/{stateSlug}/{districtSlug}', [SeoMetaController::class, 'place'])
    ->where(['stateSlug' => '[a-z0-9-]+', 'districtSlug' => '[a-z0-9-]+']);
Route::get('/', [SeoMetaController::class, 'home']);

// SPA catch-all (login, register, dashboards, buy/rent/pg/commercial…)
Route::fallback(function () {
    $path = file_exists(public_path('spa/index.html')) ? 'spa/index.html' : 'index.html';
    $html = file_get_contents(public_path($path));

    // Assets live under /spa/; rewrite so deep routes resolve them
    $html = str_replace('src="/', 'src="/spa/', $html);
    $html = str_replace('href="/', 'href="/spa/', $html);

    return response($html, 200, ['Content-Type' => 'text/html; charset=utf-8']);
});

use Illuminate\Support\Facades\Mail;

Route::get('/test-mail', function () {

    Mail::raw('Gmail SMTP is working successfully!', function ($message) {
        $message->to('harishmamindlapelli1@gmail.com')
                ->subject('Laravel SMTP Test');
    });

    return 'Email sent successfully!';
});