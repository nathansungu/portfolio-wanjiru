<?php

namespace App\Actions\Blog;

use App\DTOs\Blog\SavePostData;
use App\Models\Post;
use App\Services\HtmlSanitizer;
use App\Services\PostCoverStorage;
use App\Services\UniqueSlug;

class SavePost
{
    public function __construct(
        private HtmlSanitizer $sanitizer,
        private UniqueSlug $slugs,
        private PostCoverStorage $covers,
    ) {}

    /**
     * Creates or updates a post. The body is sanitized here, so only clean
     * HTML is ever stored. The slug is generated once and then left alone.
     * Publishing stamps `published_at` once; saving as a draft clears it.
     */
    public function handle(SavePostData $data, ?Post $post = null): Post
    {
        $post ??= new Post;

        $post->title = $data->title;
        $post->category = $data->category;
        $post->body = $this->sanitizer->clean($data->body);

        if (! $post->exists) {
            $post->slug = $this->slugs->for($data->title, Post::class, 'post');
        }

        $post->published_at = $data->publish ? ($post->published_at ?? now()) : null;

        // A new cover replaces (and deletes) the old one; removing falls back to the drawn art.
        if ($data->cover) {
            $old = $post->cover_path;
            $post->cover_path = $this->covers->store($data->cover);
            $this->covers->delete($old);
        } elseif ($data->removeCover && $post->cover_path) {
            $this->covers->delete($post->cover_path);
            $post->cover_path = null;
        }

        $post->save();

        return $post;
    }
}
