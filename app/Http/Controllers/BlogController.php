<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Seo;

class BlogController extends Controller
{
    public function index()
    {
        return view('blog.index', [
            'posts' => Post::published()->paginate(12),
            'seo' => Seo::make('Blogs', 'Explore travel tips, destination guides, and inspiration for your France adventure.', [
                'canonical' => route('blog.index'),
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Blog', 'url' => route('blog.index')]],
            ]),
        ]);
    }

    public function show(Post $post)
    {
        abort_unless($post->is_published && $post->published_at?->isPast(), 404);

        // Previous = the next older post, next = the next newer one, in the order of the blog listing
        $all = Post::published()->orderBy('id')->get(['id', 'slug', 'title', 'published_at']);
        $at = $all->search(fn (Post $p) => $p->id === $post->id);

        return view('blog.show', [
            'post' => $post,
            'previous' => $all->get($at + 1),
            'next' => $at > 0 ? $all->get($at - 1) : null,
            'seo' => Seo::make($post->seo_title ?: $post->title, $post->meta_description ?: $post->excerpt, [
                'image' => $post->image, 'noindex' => $post->noindex, 'type' => 'article',
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Blog', 'url' => route('blog.index')], ['name' => $post->title, 'url' => route('blog.show', $post->slug)]],
                'schema' => [['@context' => 'https://schema.org', '@type' => 'Article', 'headline' => $post->title, 'datePublished' => $post->published_at?->toIso8601String(), 'dateModified' => $post->updated_at->toIso8601String()]],
            ]),
        ]);
    }
}
