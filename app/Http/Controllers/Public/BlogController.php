<?php

namespace App\Http\Controllers\Public;

use App\DTOs\Blog\PostData;
use App\DTOs\SeoData;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\PostCoverStorage;
use App\Support\StructuredData;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BlogController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('public/blog/index', [
            'seo' => (new SeoData('Insights', 'Practical articles on Kenyan tax, audit, compliance and financial planning for business owners.', breadcrumbs: [['Insights', route('blog.index')]]))->toArray(),
            'posts' => PostData::collect(Post::published()->newest()->get()),
        ]);
    }

    public function show(Request $request, Post $post): Response
    {
        // The owner may preview drafts at their public URL.
        abort_unless($post->isPublished() || $request->user()?->isOwner(), 404);

        return Inertia::render('public/blog/show', [
            'seo' => (new SeoData($post->title, $post->excerpt(), image: app(PostCoverStorage::class)->url($post->cover_path), type: 'article', index: $post->published_at !== null, breadcrumbs: [['Insights', route('blog.index')], [$post->title, route('blog.show', $post)]], schema: [StructuredData::article($post)]))->toArray(),
            'post' => PostData::fromModel($post, withBody: true),
        ]);
    }
}
