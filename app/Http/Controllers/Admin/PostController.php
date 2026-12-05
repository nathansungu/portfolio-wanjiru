<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Blog\DeletePost;
use App\Actions\Blog\SavePost;
use App\Actions\Blog\SetPostPublished;
use App\DTOs\Blog\PostData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePostRequest;
use App\Models\Post;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PostController extends Controller
{
    private const CATEGORIES = ['Tax', 'Audit', 'Planning', 'Bookkeeping', 'General'];

    public function index(): Response
    {
        return Inertia::render('admin/posts/index', [
            'posts' => PostData::collect(Post::query()->orderByDesc('updated_at')->get()),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/posts/form', [
            'post' => null,
            'categories' => self::CATEGORIES,
        ]);
    }

    public function store(SavePostRequest $request, SavePost $action): RedirectResponse
    {
        $post = $action->handle($request->toData());

        Inertia::flash('toast', ['type' => 'success', 'message' => $post->isPublished() ? 'Published.' : 'Draft saved.']);

        return redirect()->route('admin.posts.index');
    }

    public function edit(Post $post): Response
    {
        return Inertia::render('admin/posts/form', [
            'post' => PostData::fromModel($post, withBody: true),
            'categories' => self::CATEGORIES,
        ]);
    }

    public function update(SavePostRequest $request, Post $post, SavePost $action): RedirectResponse
    {
        $post = $action->handle($request->toData(), $post);

        Inertia::flash('toast', ['type' => 'success', 'message' => $post->isPublished() ? 'Published.' : 'Draft saved.']);

        return redirect()->route('admin.posts.index');
    }

    public function publish(Request $request, Post $post, SetPostPublished $action): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $action->handle($post, $request->boolean('published'));

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Saved.']);

        return back();
    }

    public function destroy(Request $request, Post $post, DeletePost $action): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $action->handle($post);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Post deleted.']);

        return redirect()->route('admin.posts.index');
    }
}
