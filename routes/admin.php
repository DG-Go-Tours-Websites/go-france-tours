<?php

use App\Http\Controllers\Admin;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    // Auth (throttled)
    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'showLogin'])->middleware('admin.ip')->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware(['throttle:admin-login', 'admin.ip'])->name('login.submit');
        // second step (authenticator code / backup code) and sign in with a passkey
        Route::get('two-factor', [Admin\AuthController::class, 'showTwoFactor'])->middleware('admin.ip')->name('two-factor');
        Route::post('two-factor', [Admin\AuthController::class, 'twoFactor'])->middleware(['throttle:admin-login', 'admin.ip'])->name('two-factor.submit');
        Route::post('passkey/options', [Admin\AuthController::class, 'passkeyOptions'])->middleware(['throttle:30,1', 'admin.ip'])->name('passkey.options');
        Route::post('passkey/login', [Admin\AuthController::class, 'passkeyLogin'])->middleware(['throttle:admin-login', 'admin.ip'])->name('passkey.login');
    });

    Route::middleware(['auth:admin', 'admin.role', 'admin.setup'])->group(function () {
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
        Route::get('/', Admin\DashboardController::class)->name('dashboard');

        // My security (every admin user): password, authenticator app, passkeys
        Route::prefix('account')->name('account.')->middleware('throttle:30,1')->group(function () {
            Route::get('security', [Admin\AccountSecurityController::class, 'show'])->name('security');
            Route::post('password', [Admin\AccountSecurityController::class, 'password'])->name('password');
            Route::post('two-factor/start', [Admin\AccountSecurityController::class, 'start'])->name('two-factor.start');
            Route::post('two-factor/confirm', [Admin\AccountSecurityController::class, 'confirm'])->name('two-factor.confirm');
            Route::post('two-factor/cancel', [Admin\AccountSecurityController::class, 'cancel'])->name('two-factor.cancel');
            Route::post('two-factor/disable', [Admin\AccountSecurityController::class, 'disable'])->name('two-factor.disable');
            Route::post('two-factor/codes', [Admin\AccountSecurityController::class, 'newCodesAction'])->name('two-factor.codes');
            Route::post('passkeys/options', [Admin\AccountSecurityController::class, 'passkeyOptions'])->name('passkeys.options');
            Route::post('passkeys', [Admin\AccountSecurityController::class, 'passkeyStore'])->name('passkeys.store');
            Route::delete('passkeys/{passkey}', [Admin\AccountSecurityController::class, 'passkeyDestroy'])->name('passkeys.destroy');
        });

        // Admin > Security (administrators only)
        Route::get('security', [Admin\SecurityController::class, 'edit'])->name('security.edit');
        Route::put('security', [Admin\SecurityController::class, 'update'])->name('security.update');
        Route::post('security/blocks', [Admin\SecurityController::class, 'block'])->name('security.block');
        Route::delete('security/blocks/{block}', [Admin\SecurityController::class, 'unblock'])->name('security.unblock');
        Route::post('security/network-test', [Admin\SecurityController::class, 'networkTest'])->name('security.network-test');
        Route::post('users/{user}/reset-security', [Admin\SecurityController::class, 'resetUser'])->name('users.reset-security');

        // Enquiries
        Route::get('enquiries/export', [Admin\EnquiryController::class, 'export'])->name('enquiries.export');
        Route::resource('enquiries', Admin\EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);
        Route::post('enquiries/{enquiry}/sheet-retry', [Admin\EnquiryController::class, 'retrySheet'])->name('enquiries.sheet-retry');
        Route::post('enquiries/{enquiry}/ghl-retry', [Admin\EnquiryController::class, 'retryGhl'])->name('enquiries.ghl-retry');

        // Packages
        Route::put('packages-order', [Admin\PackageController::class, 'reorder'])->name('packages.reorder');
        Route::post('packages/bulk/{action}', [Admin\PackageController::class, 'bulk'])->whereIn('action', ['trash', 'restore', 'publish', 'unpublish', 'sample', 'unsample', 'feature', 'unfeature'])->name('packages.bulk');
        Route::resource('packages', Admin\PackageController::class)->except('show');
        Route::post('packages/{package}/duplicate', [Admin\PackageController::class, 'duplicate'])->name('packages.duplicate');
        Route::post('packages/{package}/toggle/{field}', [Admin\PackageController::class, 'toggle'])->whereIn('field', ['is_published', 'is_featured'])->name('packages.toggle');

        Route::resource('tour-types', Admin\TourTypeController::class)->except('show')->parameters(['tour-types' => 'tour_type']);
        Route::resource('destinations', Admin\DestinationController::class)->except('show');
        Route::resource('travel-styles', Admin\TravelStyleController::class)->except('show')->parameters(['travel-styles' => 'travel_style']);

        // Quiz
        Route::get('quiz', [Admin\QuizController::class, 'index'])->name('quiz.index');
        Route::post('quiz', [Admin\QuizController::class, 'store'])->name('quiz.store');
        Route::put('quiz/{step}', [Admin\QuizController::class, 'update'])->name('quiz.update');
        Route::delete('quiz/{step}', [Admin\QuizController::class, 'destroy'])->name('quiz.destroy');

        // Pages, testimonials, FAQs, blog
        Route::get('pages', [Admin\PageController::class, 'index'])->name('pages.index');
        Route::get('pages/{page}/edit', [Admin\PageController::class, 'edit'])->name('pages.edit');
        Route::put('pages/{page}', [Admin\PageController::class, 'update'])->name('pages.update');
        Route::resource('testimonials', Admin\TestimonialController::class)->except('show');
        Route::resource('faqs', Admin\FaqController::class)->except('show');
        Route::resource('team', Admin\TeamController::class)->except('show');
        Route::resource('posts', Admin\PostController::class)->except('show');

        // Settings, users, media
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::get('gohighlevel', [Admin\GhlController::class, 'edit'])->name('ghl.edit');
        Route::put('gohighlevel', [Admin\GhlController::class, 'update'])->name('ghl.update');
        Route::post('gohighlevel/test', [Admin\GhlController::class, 'test'])->name('ghl.test');
        Route::post('gohighlevel/setup', [Admin\GhlController::class, 'setup'])->name('ghl.setup');
        Route::get('google-sheets', [Admin\SheetsController::class, 'edit'])->name('sheets.edit');
        Route::put('google-sheets', [Admin\SheetsController::class, 'update'])->name('sheets.update');
        Route::post('google-sheets/test', [Admin\SheetsController::class, 'test'])->name('sheets.test');
        Route::get('recaptcha',[Admin\RecaptchaController::class, 'edit'])->name('recaptcha.edit');
        Route::put('recaptcha', [Admin\RecaptchaController::class, 'update'])->name('recaptcha.update');
        Route::post('recaptcha/test', [Admin\RecaptchaController::class, 'test'])->name('recaptcha.test');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
        Route::resource('snippets', Admin\SnippetController::class)->except('show'); // Header & Footer code (administrators only)
        Route::get('maintenance', [Admin\MaintenanceController::class, 'edit'])->name('maintenance.edit');   // maintenance mode on/off (administrators only)
        Route::put('maintenance', [Admin\MaintenanceController::class, 'update'])->name('maintenance.update');
        Route::get('history', [Admin\HistoryController::class, 'index'])->name('history.index');   // who changed what and when (Editors: read only, own areas)
        Route::get('history/{log}', [Admin\HistoryController::class, 'show'])->name('history.show');
        Route::post('history/{log}/confirm', [Admin\HistoryController::class, 'confirm'])->name('history.confirm');   // restore: administrators only
        Route::post('history/{log}/restore', [Admin\HistoryController::class, 'restore'])->name('history.restore');
        Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash.index');   // administrators only
        Route::post('trash/{type}/{id}/restore', [Admin\TrashController::class, 'restore'])->whereNumber('id')->name('trash.restore');
        Route::delete('trash/{type}/{id}', [Admin\TrashController::class, 'destroy'])->whereNumber('id')->middleware('throttle:6,1')->name('trash.destroy');
        Route::resource('users', Admin\AdminUserController::class)->except('show');
        Route::get('media', [Admin\MediaController::class, 'index'])->name('media.index');
        Route::post('media', [Admin\MediaController::class, 'store'])->name('media.store');
        Route::put('media/{media}', [Admin\MediaController::class, 'update'])->name('media.update');
        Route::delete('media/{media}', [Admin\MediaController::class, 'destroy'])->name('media.destroy');
    });
});
