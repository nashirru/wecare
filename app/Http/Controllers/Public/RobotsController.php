<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

class RobotsController extends Controller
{
    public function __invoke(): Response
    {
        $lines = [
            'User-agent: *',
            'Allow: /',
            'Disallow: /redaksi/',
            'Disallow: /storage/',
            'Disallow: /build/',
            'Disallow: /cari',
            '',
            'Sitemap: '.url('/sitemap.xml'),
            'Sitemap: '.url('/news-sitemap.xml'),
            'Sitemap: '.url('/feed'),
        ];

        return response(implode("\n", $lines)."\n", 200)
            ->header('Content-Type', 'text/plain; charset=UTF-8');
    }
}
