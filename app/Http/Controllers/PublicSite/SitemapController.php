<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\CmsPost;
use App\Models\EducationProgram;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $staticUrls = [
            ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => url('/profil'), 'priority' => '0.9', 'changefreq' => 'monthly'],
            ['loc' => url('/program'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/berita'), 'priority' => '0.8', 'changefreq' => 'daily'],
            ['loc' => url('/agenda'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => url('/galeri'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => url('/unduhan'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => url('/faq'), 'priority' => '0.7', 'changefreq' => 'monthly'],
            ['loc' => url('/kontak'), 'priority' => '0.8', 'changefreq' => 'monthly'],
            ['loc' => url('/ppdb'), 'priority' => '0.9', 'changefreq' => 'weekly'],
            ['loc' => url('/verifikasi'), 'priority' => '0.6', 'changefreq' => 'monthly'],
        ];

        $programs = EducationProgram::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['slug', 'updated_at']);

        $posts = CmsPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['slug', 'updated_at']);

        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">',
        ];

        foreach ($staticUrls as $item) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e($item['loc']).'</loc>';
            $lines[] = '    <changefreq>'.$item['changefreq'].'</changefreq>';
            $lines[] = '    <priority>'.$item['priority'].'</priority>';
            $lines[] = '  </url>';
        }

        foreach ($programs as $program) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e(url('/program/'.$program->slug)).'</loc>';
            if ($program->updated_at) {
                $lines[] = '    <lastmod>'.$program->updated_at->toAtomString().'</lastmod>';
            }
            $lines[] = '    <priority>0.8</priority>';
            $lines[] = '  </url>';
        }

        foreach ($posts as $post) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.e(url('/berita/'.$post->slug)).'</loc>';
            if ($post->updated_at) {
                $lines[] = '    <lastmod>'.$post->updated_at->toAtomString().'</lastmod>';
            }
            $lines[] = '    <priority>0.7</priority>';
            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return response(implode("\n", $lines), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
