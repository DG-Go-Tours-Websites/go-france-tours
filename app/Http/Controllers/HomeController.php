<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Page;
use App\Models\Post;
use App\Models\Testimonial;
use App\Models\TourType;
use App\Support\Seo;

class HomeController extends Controller
{
    /** The articles the source shows on its homepage, in its order; the latest posts fill any gap. */
    public const HOME_ARTICLES = [
        'france-beyond-the-postcard-experiences-you-wont-want-to-miss',
        'the-freedom-of-self-drive-travel-in-france-without-the-stress',
        'why-a-self-drive-tour-is-the-best-way-to-explore-france',
    ];

    public function __invoke()
    {
        $page = Page::byKey('home');
        $chosen = Post::published()->whereIn('slug', self::HOME_ARTICLES)->get()
            ->sortBy(fn (Post $p) => array_search($p->slug, self::HOME_ARTICLES));
        $posts = $chosen->concat(Post::published()->whereNotIn('slug', self::HOME_ARTICLES)->take(3)->get())->take(3)->values();

        return view('home', [
            'page' => $page,
            'posts' => $posts,
            'testimonials' => Testimonial::forPage(),
            'tourTypes' => TourType::active()->get(),
            'packages' => Package::published()->orderByDesc('is_featured')->orderBy('sort')->with(['tourType', 'destination', 'images'])->get(),
            'seo' => Seo::make($page->seo_title, $page->meta_description, [
                'image' => $page->og_image, 'noindex' => $page->noindex,
            ]),
        ]);
    }
}
