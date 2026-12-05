<?php

namespace App\Actions\Blog;

use App\Models\Post;

class DeletePost
{
    public function handle(Post $post): void
    {
        $post->delete();
    }
}
