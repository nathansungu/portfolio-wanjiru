<?php

namespace App\Actions\Blog;

use App\Models\Post;

class SetPostPublished
{
    public function handle(Post $post, bool $published): void
    {
        $post->update(['published_at' => $published ? ($post->published_at ?? now()) : null]);
    }
}
