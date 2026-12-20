<?php

use App\Http\Controllers\AdController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\ContactInquiryController;
use App\Http\Controllers\DashboardControlle;
use App\Http\Controllers\EventController;
use App\Http\Controllers\OAuthClientController;
use App\Http\Controllers\OAuthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/public/en', '/', 301);
Route::redirect('/en', '/', 301);
Route::redirect('/en/', '/', 301);
Route::redirect('/public', '/', 301);

use App\Http\Controllers\CurriculumController;
use App\Http\Controllers\SchoolController;
use App\Models\School;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Website\AboutController;
use App\Http\Controllers\Website\BrowseSchoolController;
use App\Http\Controllers\Website\CompareController;
use App\Http\Controllers\Website\WhatsAppClickController;
use App\Http\Controllers\Website\HomeController;
use App\Http\Controllers\Website\HomeControllere;
use App\Http\Controllers\Website\ReviewController;
use App\Http\Controllers\Website\AdvertisementPageController;

use App\Http\Controllers\UserProfileController;

use App\Http\Controllers\SchoolImageGalleryController;
use App\Http\Controllers\Website\WebsiteAnnouncementController;


use App\Http\Controllers\SchoolStudyMaterialController;
use App\Http\Controllers\StudyMaterialController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VideoCategoryController;
use App\Http\Controllers\VideoCommentController;
use App\Http\Controllers\VideoController;
use App\Http\Controllers\VideoReactionController;
use App\Http\Controllers\Website\VideoWebsiteController;
use App\Http\Controllers\Website\TestimonialController;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

// Legacy /public/* URLs were indexed by Google when the document root was
// misconfigured. Redirect them 301 to the same path without the /public prefix
// so search-engine traffic lands on the real page instead of a 404.
Route::get('/public/{any}', function ($any) {
    return redirect('/' . ltrim($any, '/'), 301);
})->where('any', '.*');

Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => ['localize', 'localizationRedirect', 'localeViewPath']
], function () {

    Route::middleware(['auth', 'verified', 'role:super-admin|school-admin'])->group(function () {

        Route::get('/dashboard', [DashboardControlle::class, 'index'])->name('dashboard');


        // Add the custom create route separately
        Route::resource('schools', SchoolController::class);
        Route::post('curriculums/quick-store', [CurriculumController::class, 'quickStore'])->name('curriculums.quick-store');
        // User Management Routes
        Route::resource('users', UserController::class);
        // [SK-SEC-011 | 2026-12-18] users/{user}/status route hata diya: kuch save nahi karta tha, bas jhoota success deta tha

        // Route::get('/school/create', [SchoolController::class, 'create'])->name('schools.create');

        // Events Routes
        Route::resource('events', EventController::class);
        Route::put('/events/{event}/status', [EventController::class, 'updateStatus'])->name('events.update_status');


        // routes/web.php
        Route::get('/pages/{event_id}', [PageController::class, 'index'])->name('pages.index');
        Route::get('/pages/create/{school_uuid}/{event_id}', [PageController::class, 'create'])->name('pages.create');
        Route::get('/pages/{id}/edit', [PageController::class, 'edit'])->name('pages.edit');
        Route::put('/pages/{id}', [PageController::class, 'update'])->name('pages.update');
        Route::delete('/pages/{id}', [PageController::class, 'destroy'])->name('pages.destroy');
        Route::post('/pages/store', [PageController::class, 'store'])->name('pages.store');
        Route::get('/pages/{slug}/{page_uuid}', [PageController::class, 'show'])->name('pages.show');

        // Branch Routes within School context
        // Route::prefix('schools/{school}')->group(function () {
        Route::get('schools/{school}/branches', [BranchController::class, 'index'])->name('schools.branches.index');
        Route::get('schools/{school}/branches/create', [BranchController::class, 'create'])->name('schools.branches.create');
        Route::post('schools/{school}/branches', [BranchController::class, 'store'])->name('schools.branches.store');
        Route::get('schools/{school}/branches/{branch}', [BranchController::class, 'show'])->name('schools.branches.show');
        Route::get('schools/{school}/branches/{branch}/edit', [BranchController::class, 'edit'])->name('schools.branches.edit');
        Route::put('schools/{school}/branches/{branch}', [BranchController::class, 'update'])->name('schools.branches.update');
        Route::delete('schools/{school}/branches/{branch}', [BranchController::class, 'destroy'])->name('schools.branches.destroy');
        // });

        // // API route for fetching branches (for event forms)
        Route::get('/api/schools/{school}/branches', function (School $school) {
            // [SK-SEC-007 | 2026-12-17] doosre school ki branches nahi
            \Illuminate\Support\Facades\Gate::authorize('view', $school);

            return $school->branches()->where('status', 'active')->get();
        });

        Route::resource('dashboard/announcements', AnnouncementController::class);


        // Videos Routes

        // Public routes
        Route::get('dashboard/videos/', [VideoController::class, 'index'])->name('admin.videos.index');

        // Protected routes

        Route::get('dashboard/videos/my-videos', [VideoController::class, 'myVideos'])->name('admin.videos.my-videos');
        Route::get('dashboard/videos/create', [VideoController::class, 'create'])->name('admin.videos.create');
        Route::post('dashboard/videos/', [VideoController::class, 'store'])->name('admin.videos.store');
        Route::get('dashboard/videos/{video}/edit', [VideoController::class, 'edit'])->name('admin.videos.edit');
        Route::put('dashboard/videos/{video}', [VideoController::class, 'update'])->name('admin.videos.update');
        Route::delete('dashboard/videos/{video}', [VideoController::class, 'destroy'])->name('admin.videos.destroy');

        // Comments
        Route::post('dashboard/videos/{video}/comments', [VideoCommentController::class, 'store'])->name('admin.videos.comments.store');
        Route::post('dashboard/videos/comments/{comment}/like', [VideoCommentController::class, 'like'])->name('admin.videos.comments.like');
        Route::delete('dashboard/videos/comments/{comment}', [VideoCommentController::class, 'destroy'])->name('admin.videos.comments.destroy');


        Route::get('dashboard/videos/{slug}', [VideoController::class, 'show'])->name('admin.videos.show');

        // Admin video categories
        // Route::resource('dashboard/video-categories', VideoCategoryController::class)->except(['admin.show']);
        Route::prefix('dashboard/video-categories')->name('video-categories.')->group(function () {
            Route::get('/', [VideoCategoryController::class, 'index'])->name('index');
            Route::post('/', [VideoCategoryController::class, 'store'])->name('store');
            Route::get('/{videoCategory}/edit', [VideoCategoryController::class, 'edit'])->name('edit');
            Route::put('/{videoCategory}', [VideoCategoryController::class, 'update'])->name('update');
            Route::delete('/{videoCategory}', [VideoCategoryController::class, 'destroy'])->name('destroy');

            // Optional bulk actions
            Route::post('/bulk-action', [VideoCategoryController::class, 'bulkAction'])->name('bulk.action');
            Route::post('/update-sort', [VideoCategoryController::class, 'updateSortOrder'])->name('update.sort');
        });
    });

    Route::middleware('guest')->group(function () {
        Route::post('/schools/register', [SchoolController::class, 'register'])
            ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
            ->name('school.register');
    });

    Route::get('/', [HomeController::class, 'home'])->name('website.home');
    Route::get('/search/suggest', [HomeController::class, 'searchSuggest'])
        ->middleware('throttle:90,1')
        ->name('search.schools.suggest');
    Route::get('/search', [HomeController::class, 'search'])
        ->middleware('throttle:120,1')
        ->name('search.schools');

    // ===== ADD THIS CONTACT ROUTE =====
    Route::get('/contact', [ContactInquiryController::class, 'create'])->name('website.contact');

    Route::get('/all/schools', [BrowseSchoolController::class, 'index'])->name('browseSchools.index');
    Route::get('/browse/schools/search', [BrowseSchoolController::class, 'search'])->name('browseSchools.search');
    Route::get('/school/profile/{slug}', [BrowseSchoolController::class, 'show'])->name('browseSchools.show')
        ->where('slug', '[a-zA-Z0-9\-]+');
    // [SK-FEAT-002 | 2026-12-20] school ke WhatsApp button ka click count: throttle + RejectSpamBots (form_token time-trap, JS meta se bhejta hai)
    Route::post('/school/profile/{slug}/whatsapp-click', [WhatsAppClickController::class, 'store'])
        ->middleware(['throttle:30,1', \App\Http\Middleware\RejectSpamBots::class])
        ->where('slug', '[a-zA-Z0-9\-]+')
        ->name('whatsapp.click');
    // Legacy UUID redirect — keeps old links working with a 301
    Route::get('/school/profile/{uuid}', [BrowseSchoolController::class, 'redirectFromUuid'])
        ->where('uuid', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}');
    Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');

    Route::get('/about', [AboutController::class, 'index'])->name('about');
    // [SK-CLEAN-016 | 2026-12-16] Web /insights page hata diya (route pehle se band tha); API /insights alag hai.
    Route::get('/insights/digital-transformation', [AboutController::class, 'digitalTransformation'])->name('insights.digital_transformation');
    Route::get('/insights/school-community', [AboutController::class, 'schoolCommunity'])->name('insights.school_community');
    Route::get('/insights/school-marketing', [AboutController::class, 'schoolMarketing'])->name('insights.school_marketing');

    Route::get('/how_it_works', [HomeController::class, 'howItWorks'])->name('website.how_it_works');

    // Route::middleware(['auth'])->group(function () {
    //     Route::prefix('school-image-galleries')->group(function () {
    //         Route::get('/', [SchoolImageGalleryController::class, 'index'])->name('school-image-galleries.index');
    //         Route::post('/', [SchoolImageGalleryController::class, 'store'])->name('school-image-galleries.store');
    //         Route::get('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'show'])->name('school-image-galleries.show');
    //         Route::put('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'update'])->name('school-image-galleries.update');
    //         Route::delete('/{schoolImageGallery}', [SchoolImageGalleryController::class, 'destroy'])->name('school-image-galleries.destroy');
    //     });
    // });

    // User Profile Routes
    Route::middleware(['auth'])->group(function () {
        Route::prefix('user_profile')->group(function () {
            Route::get('/', [UserProfileController::class, 'show'])->name('user_profile.show');
            Route::get('/edit', [UserProfileController::class, 'edit'])->name('user_profile.edit');
            Route::put('/update', [UserProfileController::class, 'update'])->name('user_profile.update');
        });

        // "Login with Skoolyst" — step 1. Guests land here, the `auth`
        // middleware stores this URL as the intended redirect and sends
        // them to login; AuthenticatedSessionController::store() sends them
        // straight back here afterwards (Laravel's built-in intended-URL
        // mechanism — no custom code needed for that hop).
        Route::get('/oauth/authorize', [OAuthController::class, 'authorize'])->name('oauth.authorize');

        // Consumer apps send a logged-in user here when SSO found a local
        // account with this email but it isn't verified yet (see
        // OAuthController::verifyRequired()) — sends a verification email
        // that returns the user to /oauth/authorize once clicked, instead
        // of leaving them stuck on the consumer app's error page.
        Route::get('/oauth/verify-required', [OAuthController::class, 'verifyRequired'])->name('oauth.verify-required');
    });
    // advertisement pages
    Route::get('/event_list/{id}', [AdvertisementPageController::class, 'index'])->name('advertisement_pages.index');
    Route::get('/page-view/{slug}/{page_uuid}', [AdvertisementPageController::class, 'show'])->name('advertisement_pages.show');

    // Central ad engine (ads.skoolyst.com) — click redirect.
    // [SK-SEC-017 | 2026-12-19] /ads-debug aur /email-debug (temporary debug routes) hata diye gaye.
    Route::get('/ads/click/{placement}', [AdController::class, 'click'])->name('ads.click');

    // [SK-SEC-016 | 2026-12-19] public form par throttle + spam guard (neeche ke 5 routes)
    Route::post('/schools/{school}/reviews', [ReviewController::class, 'store'])
        ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
        ->name('website.school.reviews.store');


    Route::post('/contact-inquiry', [ContactInquiryController::class, 'store'])
        ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
        ->name('contact.inquiry.store');

    Route::middleware(['auth', 'verified', 'role:super-admin|school-admin'])->group(function () {

        // Admin routes 
        Route::get('school-admin/inquiries', [ContactInquiryController::class, 'index'])->name('admin.inquiries.index');
        // [SK-SEC-015 | 2026-12-19] stats route `{inquiry}` se PEHLE (pehle baad mein thi, to 'stats' ko inquiry id samajh kar 404 aata tha)
        Route::get('school-admin/inquiries/stats', [ContactInquiryController::class, 'getStats'])->name('admin.inquiries.stats');
        Route::get('school-admin/inquiries/{inquiry}', [ContactInquiryController::class, 'show'])->name('admin.inquiries.show');
        Route::patch('school-admin/inquiries/{inquiry}/status', [ContactInquiryController::class, 'updateStatus'])->name('admin.inquiries.updateStatus');
        Route::post('school-admin/inquiries/{inquiry}/assign', [ContactInquiryController::class, 'assign'])->name('admin.inquiries.assign');
        // Admin Review Routes
        Route::get('dashboard/reviews', [App\Http\Controllers\ReviewController::class, 'index'])->name('reviews.index');
        Route::get('dashboard/reviews/create', [App\Http\Controllers\ReviewController::class, 'create'])->name('reviews.create');
        Route::post('dashboard/reviews', [App\Http\Controllers\ReviewController::class, 'store'])->name('reviews.store');
        Route::get('dashboard/reviews/{review}', [App\Http\Controllers\ReviewController::class, 'show'])->name('reviews.show');
        Route::get('dashboard/reviews/{review}/edit', [App\Http\Controllers\ReviewController::class, 'edit'])->name('reviews.edit');
        Route::put('dashboard/reviews/{review}', [App\Http\Controllers\ReviewController::class, 'update'])->name('reviews.update');
        Route::delete('dashboard/reviews/{review}', [App\Http\Controllers\ReviewController::class, 'destroy'])->name('reviews.destroy');

        // Additional routes
        Route::post('dashboard/reviews/{review}/update-status', [App\Http\Controllers\ReviewController::class, 'updateStatus'])->name('reviews.update-status');
        Route::post('dashboard/reviews/bulk-action', [App\Http\Controllers\ReviewController::class, 'bulkAction'])->name('reviews.bulk-action');
        Route::get('dashboard/reviews/get-branches', [App\Http\Controllers\ReviewController::class, 'getBranches'])->name('reviews.get-branches');


        // Branch Image Management Routes
        Route::prefix('schools/{school}/branches/{branch}')->group(function () {
            Route::get('/images', [BranchController::class, 'imagesIndex'])->name('schools.branches.images.index');
            Route::post('/images', [BranchController::class, 'storeImages'])->name('schools.branches.images.store');
            Route::delete('/images/{image}', [BranchController::class, 'deleteImage'])->name('schools.branches.images.destroy');
            Route::put('/images/{image}', [BranchController::class, 'updateImage'])->name('schools.branches.images.update');
            Route::post('/images/reorder', [BranchController::class, 'reorderImages'])->name('schools.branches.images.reorder');
            Route::get('/images/stats', [BranchController::class, 'getImageStats'])->name('schools.branches.getImageStats');
        });


        // In routes/web.php
        Route::prefix('dashboard')->middleware(['auth', 'role:super-admin'])->group(function () {
            // Study Materials
            Route::resource('study-materials', StudyMaterialController::class);

            // "Login with Skoolyst" — Connected Apps management.
            Route::resource('oauth-clients', OAuthClientController::class)->except(['show']);
            Route::post('oauth-clients/{oauthClient}/regenerate-secret', [OAuthClientController::class, 'regenerateSecret'])
                ->name('oauth-clients.regenerate-secret');
        });

        // School Admin Routes
            Route::prefix('school')->name('school.')->middleware(['auth', 'role:school-admin'])->group(function () {
            Route::get('/study-materials', [SchoolStudyMaterialController::class, 'index'])->name('study-materials.index');
        });
    });


    // Notification routes
    Route::middleware(['auth'])->group(function () {
        Route::get('admin/inquiries/notification-count', [ContactInquiryController::class, 'getNotificationCount'])->name('admin.inquiries.notification-count');
        Route::post('admin/inquiries/{inquiry}/mark-read', [ContactInquiryController::class, 'markAsRead'])->name('admin.inquiries.mark-read');
    });

    Route::get('/announcement/{announcement}', [WebsiteAnnouncementController::class, 'show'])->name('website.announcements.show');
    Route::post('announcements/{uuid}/comments', [WebsiteAnnouncementController::class, 'storeComment'])
        ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
        ->name('announcements.comments.store');

    // Route::post('announcements/{uuid}/comments', [AnnouncementController::class, 'storeComment'])
    //     ->name('announcements.comments.store');

    // Comments
    // Route::post('dashboard/videos/{video}/comments', [VideoCommentController::class, 'store'])->name('admin.videos.comments.store');
    // Route::post('dashboard/videos/comments/{comment}/like', [VideoCommentController::class, 'like'])->name('admin.videos.comments.like');
    // Route::delete('dashboard/videos/comments/{comment}', [VideoCommentController::class, 'destroy'])->name('admin.videos.comments.destroy');

    // Reactions
    Route::post('dashboard/videos/{video}/reactions', [VideoReactionController::class, 'store'])->name('videos.reactions.store');

    Route::view('privacy', 'website.privacy')->name('website.privacy');
    Route::view('terms', 'website.terms')->name('website.terms');


    Route::get('videos/', [VideoWebsiteController::class, 'index'])->name('website.videos.index');
    Route::get('videos/category/{slug}', [VideoWebsiteController::class, 'category'])->name('website.videos.category');
    Route::get('videos/{slug}', [VideoWebsiteController::class, 'show'])->name('website.videos.show');
    Route::post('videos/{video}/watch-time', [VideoWebsiteController::class, 'trackWatchTime'])
        ->middleware('throttle:120,1')
        ->name('website.videos.watch-time');

    // Comments
    Route::post('videos/{video}/comments', [VideoWebsiteController::class, 'storeComment'])
        ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
        ->name('website.videos.comments.store');
    // GET fallback so search-engine crawlers hitting this POST-only action URL get a
    // 302 redirect instead of a 405/500 (the source of "Blocked due to other 4xx/5xx"
    // entries in Google Search Console).
    Route::get('videos/{video}/comments', function () {
        return redirect()->route('website.videos.index');
    })->name('website.videos.comments.redirect');



    Route::post('/testimonials', [TestimonialController::class, 'store'])
        ->middleware(['throttle:5,10', \App\Http\Middleware\RejectSpamBots::class])
        ->name('testimonials.store');
    Route::get('/testimonials', [TestimonialController::class, 'index'])->name('testimonials.index');


    // [SK-CLEAN-010 | 2026-12-13] Blog, Shop aur MCQ/Quiz ab alag apps hain (blog./store./mcqs.skoolyst.com).
    // Purane indexed URLs 410 Gone dete rahenge taake Google jaldi hata de. Pehle 15 alag closures + route names the
    // (kisi view ne use nahi kiye); ab ek chhoti list hai. Naya module URL yahan add na karein, sirf purane hatane ke liye.
    foreach ([
        'blog', 'blog/{slug}', 'blog/category/{slug}', 'blog/tag/{tag}',
        'shop', 'shop/{uuid}', 'products',
        'quiz', 'quiz/test/{test_type}', 'quiz/subject/{subject}', 'quiz/subject/{subject}/topic/{topic}',
        'quiz/test/{test_type}/subject/{subject}', 'quiz/practice/{mcq}', 'quiz/mock-tests', 'quiz/mock-tests/{mock_test}',
    ] as $removedPath) {
        Route::get($removedPath, fn () => abort(410, 'This section has been permanently removed.'));
    }

    require __DIR__ . '/auth.php';
});
