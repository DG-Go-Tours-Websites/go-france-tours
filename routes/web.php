<?php

use App\Http\Controllers\BlogController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PackageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\TourTypeController;
use App\Support\SourceContent;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

Route::get('/packages', [PackageController::class, 'index'])->name('packages.index');
// the source's package filter addresses
Route::get('/packages/{filter}', fn () => redirect()->route('packages.index', status: 301))->where('filter', '(tour-type|pice|price)-[A-Za-z0-9-]*');
Route::get('/packages/{package:slug}', [PackageController::class, 'show'])->name('packages.show');
Route::get('/destinations', [DestinationController::class, 'index'])->name('destinations.index');
Route::get('/destinations/{slug}', [DestinationController::class, 'show'])->name('destinations.show');
Route::get('/travel-styles', [\App\Http\Controllers\TravelStyleController::class, 'index'])->name('travel-styles.index');
Route::get('/travel-styles/{slug}', [\App\Http\Controllers\TravelStyleController::class, 'show'])->name('travel-styles.show');
Route::get('/tours/{slug}', [TourTypeController::class, 'show'])->name('tours.show');

Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/meet-our-team', [PageController::class, 'team'])->name('team');
Route::get('/testimonials', [PageController::class, 'testimonials'])->name('testimonials');
Route::get('/faqs', [PageController::class, 'faqs'])->name('faqs');
Route::get('/contact', [PageController::class, 'contact'])->name('contact');
Route::get('/terms-and-conditions', [PageController::class, 'terms'])->name('terms');
Route::get('/privacy-policy', [PageController::class, 'privacy'])->name('privacy');
Route::get('/photo-credits', [PageController::class, 'credits'])->name('credits');

Route::get('/blogs', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blogs/{post:slug}', [BlogController::class, 'show'])->name('blog.show');

// Every enquiry form posts here.
Route::post('/enquiry', [EnquiryController::class, 'store'])->middleware('throttle:enquiries')->name('enquiry.store');
Route::get('/thank-you', [EnquiryController::class, 'thankYou'])->name('thank-you');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

require __DIR__.'/admin.php';

// gofrancetours.com URLs -> the same content here (301), so copied links, bookmarks and old ads keep working.
// Blog posts published at /{slug} on the source are redirected by PageController@show.
foreach (['about-us' => 'about', 'contact-us' => 'contact', 'frequently-asked-questions' => 'faqs', 'faq' => 'faqs',
    'blog' => 'blog.index', 'privacy-policies' => 'privacy', 'home-old' => 'home', 'home-new' => 'home', 'landing-page' => 'home'] as $from => $to) {
    Route::get("/$from", fn () => redirect()->route($to, status: 301));
}
foreach (SourceContent::TOUR_PAGES as $type) {
    Route::get("/$type", fn () => redirect()->route('tours.show', $type, 301));
}
Route::get('/package/{slug}', fn (string $slug) => redirect()->route('packages.show', $slug, 301))->where('slug', '[A-Za-z0-9-]+');
Route::get('/team/{slug}', fn () => redirect()->route('team', status: 301));
// the source's archive pages
foreach (['tour-type' => 'packages.index', 'interests' => 'packages.index', 'category' => 'blog.index', 'author' => 'blog.index'] as $archive => $to) {
    Route::get("/$archive/{any}", fn () => redirect()->route($to, status: 301))->where('any', '.*');
}

// Landing pages copied from gofrancetours.com: /{slug} (pages.slug; Admin > Pages). Keep last.
Route::get('/{slug}', [PageController::class, 'show'])->where('slug', '[a-z0-9][a-z0-9-]*')->name('pages.show');

// The admin sign-in at a custom address (Admin > Security) is POSTed here; any other path is a 404.
Route::post('/{slug}', [PageController::class, 'loginSubmit'])->where('slug', '[a-z0-9][a-z0-9-]*')->middleware('throttle:admin-login');

// Unknown URLs run through the web middleware (session, CSRF) so the custom 404 page can show the enquiry modal.
Route::fallback(fn () => abort(404));
