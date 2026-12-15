<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\Package;
use App\Models\Page;
use App\Models\Testimonial;
use App\Support\Seo;

/** About, Contact, Terms, Privacy and the pages copied from gofrancetours.com: all editable in Admin > Pages. */
class PageController extends Controller
{
    private function render(string $key, string $view, string $routeName, array $extra = [])
    {
        $page = Page::byKey($key);

        return view($view, $extra + [
            'page' => $page, 'content' => self::content($page),
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, [
                'image' => $page->og_image, 'noindex' => $page->noindex,
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => route($routeName)]],
            ]),
        ]);
    }

    /** Page rich text with {company} filled in and a leading heading that only repeats the page title removed. */
    public static function content(Page $page): string
    {
        $html = str_replace('{company}', e(\App\Models\Setting::get('company_name')), (string) $page->content);
        $title = preg_replace('/[^a-z]/', '', strtolower($page->title));

        return preg_replace_callback('~^\s*<h[1-3]>(.*?)</h[1-3]>~s', fn ($m) => preg_replace('/[^a-z]/', '', strtolower(strip_tags($m[1]))) === $title
            || in_array(preg_replace('/[^a-z]/', '', strtolower(strip_tags($m[1]))), ['aboutus', 'termsandconditions', 'privacypolicy'], true) ? '' : $m[0], $html);
    }

    public function about() { return $this->render('about', 'pages.about', 'about', ['testimonials' => Testimonial::forPage()]); }

    /** Meet Our Team: consultant cards from Admin > Team, intro text from Admin > Pages. */
    public function team() { return $this->render('team', 'pages.team', 'team', ['members' => \App\Models\TeamMember::active()->get()]); }

    public function testimonials()
    {
        return view('pages.testimonials', [
            'testimonials' => Testimonial::active()->get(),
            'seo' => Seo::make('Testimonials', 'See what travelers from around the world are saying about their France adventures with us.', [
                'canonical' => route('testimonials'),
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'Testimonials', 'url' => route('testimonials')]],
            ]),
        ]);
    }

    public function faqs()
    {
        $faqs = Faq::home()->get();

        return view('pages.faqs', [
            'faqs' => $faqs,
            'seo' => Seo::make('Frequently Asked Questions', 'Answers about booking, payments, itineraries, travel requirements and being on tour in France with Go France Tours.', [
                'canonical' => route('faqs'), 'schema' => [Seo::faqSchema($faqs)],
                'breadcrumbs' => [['name' => 'Home', 'url' => url('/')], ['name' => 'FAQs', 'url' => route('faqs')]],
            ]),
        ]);
    }

    public function contact() { return $this->render('contact', 'pages.contact', 'contact'); }

    public function terms() { return $this->render('terms', 'pages.legal', 'terms'); }

    public function privacy() { return $this->render('privacy', 'pages.legal', 'privacy'); }

    public function credits()
    {
        return view('pages.credits', [
            'seo' => Seo::make('Photo Credits', 'Where the photographs on this website come from.', ['canonical' => route('credits')]),
        ]);
    }

    /** /{slug}: a landing page copied from gofrancetours.com, or a content page (pages.slug). */
    /** The admin sign-in at its custom address (Admin > Security): a single-segment path, so it is answered here, after every fixed route. */
    private function customLogin(string $slug): bool
    {
        return \App\Support\Security\Sec::loginPath() !== '' && $slug === \App\Support\Security\Sec::loginPath();
    }

    public function loginSubmit(\Illuminate\Http\Request $request, string $slug)
    {
        abort_unless($this->customLogin($slug), 404);

        return app(\App\Http\Middleware\AdminIpGuard::class)->handle($request, fn ($r) => app(\App\Http\Controllers\Admin\AuthController::class)->login($r));
    }

    public function show(string $slug)
    {
        if ($this->customLogin($slug)) {
            return app(\App\Http\Middleware\AdminIpGuard::class)->handle(request(), fn ($r) => app(\App\Http\Controllers\Admin\AuthController::class)->showLogin($r));
        }
        $page = Page::where('slug', $slug)->whereIn('template', ['landing', 'content'])->first();
        if (! $page) {
            // gofrancetours.com publishes blog posts at /{slug}
            $post = \App\Models\Post::published()->where('slug', $slug)->firstOrFail();

            return redirect()->route('blog.show', $post->slug, 301);
        }
        $crumbs = [['name' => 'Home', 'url' => url('/')], ['name' => $page->title, 'url' => url($slug)]];

        if ($page->template === 'landing') {
            return self::landing($page, $crumbs);
        }

        return view('pages.legal', [
            'page' => $page, 'content' => self::content($page),
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, ['image' => $page->og_image, 'noindex' => $page->noindex, 'breadcrumbs' => $crumbs]),
        ]);
    }

    /** Render a landing page (typed sections in pages.data.sections). Also used for the tour type pages. */
    public static function landing(Page $page, array $crumbs, $testimonials = null, $extraFaqs = null)
    {
        $sections = collect($page->data['sections'] ?? []);
        $faqs = $sections->where('type', 'faq')->flatMap(fn ($s) => $s['items'] ?? [])->map(fn ($f) => (object) ['question' => $f['q'], 'answer' => $f['a']]);
        $faqs = $faqs->concat($extraFaqs ?? []);

        return view('landing.show', [
            'page' => $page, 'sections' => $sections->all(), 'testimonials' => $testimonials ?? Testimonial::forPage(), 'extraFaqs' => $extraFaqs,
            'packagesBySlug' => Package::published()->whereIn('slug', $sections->pluck('slugs')->flatten()->filter()->all())->with(['tourType', 'images'])->get()->keyBy('slug'),
            // the six campaign pages show only the logo and "Get Quote Now!" in the header, as on the source
            'minimalHeader' => str_starts_with($page->key, 'landing-') && $page->slug !== 'why-us',
            'seo' => Seo::make($page->seo_title ?: $page->title, $page->meta_description, [
                'image' => $page->og_image ?: ($sections->firstWhere('type', 'hero')['image'] ?? null),
                'noindex' => $page->noindex, 'breadcrumbs' => $crumbs, 'schema' => array_values(array_filter([Seo::faqSchema($faqs)])),
            ]),
        ]);
    }
}
