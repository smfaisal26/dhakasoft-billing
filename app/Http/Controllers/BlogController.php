<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\WebsiteSeo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(): View
    {
        $posts = Post::published()->latest('published_at')->latest('id')->paginate(12);
        abort_if($posts->isEmpty() && $posts->currentPage() > 1, 404);

        return view('blog', [
            'front' => true,
            'seo' => $posts->isEmpty() ? null : WebsiteSeo::forBlog($posts->currentPage()),
            'posts' => $posts,
        ]);
    }

    /** Only an admin can open a post that is not published yet, to check it. */
    public function show(Request $request, Post $post): View
    {
        abort_unless($post->isPublished() || $request->user()?->isAdmin(), 404);

        return view('blog-post', [
            'front' => true,
            'seo' => $post->isPublished() ? WebsiteSeo::forPost($post) : null,
            'post' => $post,
            'more' => Post::published()->whereKeyNot($post->id)->latest('published_at')->limit(3)->get(),
        ]);
    }
}
