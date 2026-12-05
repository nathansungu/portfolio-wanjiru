<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\Post;
use App\Models\Service;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function sitemap(): Response
    {
        $urls = collect(['home', 'about', 'expertise.index', 'contact', 'book', 'services.index', 'blog.index', 'shop.index', 'privacy'])
            ->map(fn (string $name) => ['loc' => route($name), 'lastmod' => null]);

        $urls = $urls
            ->concat(Service::published()->get()->map(fn ($s) => ['loc' => route('services.show', $s), 'lastmod' => $s->updated_at]))
            ->concat(Post::published()->get()->map(fn ($p) => ['loc' => route('blog.show', $p), 'lastmod' => $p->updated_at]))
            ->concat(Book::published()->get()->map(fn ($b) => ['loc' => route('shop.show', $b), 'lastmod' => $b->updated_at]));

        return response()
            ->view('sitemap', ['urls' => $urls])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        $body = "User-agent: *\nDisallow: /admin\nDisallow: /portal\nDisallow: /settings\nDisallow: /mpesa\n\nSitemap: ".route('sitemap')."\n";

        return response($body, 200, ['Content-Type' => 'text/plain']);
    }
}
