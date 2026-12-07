<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth;
use App\Http\Controllers\DashboardRedirectController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\Public as PublicSite;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public site
|--------------------------------------------------------------------------
*/
Route::get('/', PublicSite\HomeController::class)->name('home');
Route::get('about', PublicSite\AboutController::class)->name('about');
Route::get('expertise', [PublicSite\ExpertiseController::class, 'index'])->name('expertise.index');
Route::get('expertise/{slug}', [PublicSite\ExpertiseController::class, 'show'])->name('expertise.show');
Route::get('contact', [PublicSite\ContactController::class, 'show'])->name('contact');
Route::post('contact', [PublicSite\ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('book', [PublicSite\BookingController::class, 'show'])->name('book');
Route::post('book', [PublicSite\BookingController::class, 'store'])->middleware('throttle:10,1')->name('book.store');
Route::get('book/confirmed/{appointment}', [PublicSite\BookingController::class, 'confirmation'])->middleware('signed')->name('book.confirmation');
Route::get('services', [PublicSite\ServiceController::class, 'index'])->name('services.index');
Route::get('services/{service:slug}', [PublicSite\ServiceController::class, 'show'])->name('services.show');
Route::get('services/{service:slug}/request', [PublicSite\ServiceController::class, 'start'])->middleware(['auth', 'verified'])->name('services.request');
Route::get('blog', [PublicSite\BlogController::class, 'index'])->name('blog.index');
Route::get('blog/{post:slug}', [PublicSite\BlogController::class, 'show'])->name('blog.show');
Route::get('shop', [PublicSite\ShopController::class, 'index'])->name('shop.index');
Route::get('shop/{book:slug}', [PublicSite\ShopController::class, 'show'])->name('shop.show');
Route::get('shop/{book:slug}/start', [PublicSite\ShopController::class, 'start'])->middleware(['auth', 'verified'])->name('shop.start');
Route::post('newsletter', [PublicSite\NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter.subscribe');
Route::get('newsletter/confirm/{token}', [PublicSite\NewsletterController::class, 'accept'])->middleware('signed')->name('newsletter.confirm');
Route::get('newsletter/free-download', [PublicSite\NewsletterController::class, 'magnet'])->middleware(['signed', 'throttle:20,1'])->name('newsletter.magnet');
Route::get('newsletter/unsubscribe/{token}', [PublicSite\NewsletterController::class, 'confirm'])->name('newsletter.unsubscribe');
Route::post('newsletter/unsubscribe/{token}', [PublicSite\NewsletterController::class, 'unsubscribe'])->middleware('throttle:10,1')->name('newsletter.unsubscribe.store');
Route::post('mpesa/callback/{token}', PublicSite\MpesaCallbackController::class)->middleware('throttle:120,1')->name('mpesa.callback');
Route::get('sitemap.xml', [PublicSite\SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('robots.txt', [PublicSite\SitemapController::class, 'robots'])->name('robots');
Route::get('privacy', PublicSite\PrivacyController::class)->name('privacy');

/*
|--------------------------------------------------------------------------
| Authenticated (clients and owner)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->prefix('two-factor-email')->name('two-factor.email.')->group(function () {
    Route::get('/', [Auth\EmailTwoFactorController::class, 'show'])->name('show');
    Route::post('/', [Auth\EmailTwoFactorController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
    Route::post('resend', [Auth\EmailTwoFactorController::class, 'resend'])->middleware('throttle:5,1')->name('resend');
});

// "Other options → Email me a code" on Fortify's authenticator-app challenge
// (mid-login, so the user is still a guest; the pending login is in the session).
Route::middleware('guest')->prefix('two-factor-challenge/email')->name('two-factor.challenge-email.')->group(function () {
    Route::post('send', [Auth\TwoFactorChallengeEmailController::class, 'send'])->middleware('throttle:5,1')->name('send');
    Route::post('/', [Auth\TwoFactorChallengeEmailController::class, 'verify'])->middleware('throttle:10,1')->name('verify');
});

Route::middleware(['auth', 'verified', 'two-factor'])->group(function () {
    Route::get('dashboard', DashboardRedirectController::class)->name('dashboard');
});

/*
|--------------------------------------------------------------------------
| Client portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'two-factor'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', Portal\DashboardController::class)->name('dashboard');
    Route::post('appointments/{appointment}/cancel', [Portal\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('shop', [Portal\ShopController::class, 'index'])->name('shop.index');
    Route::get('cart', [Portal\CartController::class, 'index'])->name('cart.index');
    Route::post('cart/{book:slug}', [Portal\CartController::class, 'add'])->name('cart.add');
    Route::delete('cart/{book:slug}', [Portal\CartController::class, 'remove'])->name('cart.remove');
    Route::post('checkout', [Portal\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout');
    Route::get('orders', [Portal\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/{order}', [Portal\OrderController::class, 'show'])->name('orders.show');
    Route::get('library', [Portal\LibraryController::class, 'index'])->name('library.index');
    Route::get('requests', [Portal\ServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('appointments', [Portal\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('library/{book:slug}/download', [Portal\LibraryController::class, 'download'])->withTrashed()->name('library.download');
    Route::post('services/{service:slug}/requests', [Portal\ServiceRequestController::class, 'store'])->name('requests.store');
});

/*
|--------------------------------------------------------------------------
| Owner dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified', 'two-factor', 'owner'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');
    Route::get('users', [Admin\UserController::class, 'index'])->name('users.index');
    Route::post('users', [Admin\UserController::class, 'store'])->middleware('throttle:30,1')->name('users.store');
    Route::get('appointments', [Admin\AppointmentController::class, 'index'])->name('appointments.index');
    Route::get('appointments/create', [Admin\AppointmentController::class, 'create'])->name('appointments.create');
    Route::post('appointments', [Admin\AppointmentController::class, 'store'])->middleware('throttle:30,1')->name('appointments.store');
    Route::post('appointments/{appointment}/cancel', [Admin\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('requests', [Admin\ServiceRequestController::class, 'index'])->name('requests.index');
    Route::get('requests/create', [Admin\ServiceRequestController::class, 'create'])->name('requests.create');
    Route::post('requests', [Admin\ServiceRequestController::class, 'store'])->middleware('throttle:30,1')->name('requests.store');
    Route::patch('requests/{serviceRequest}/status', [Admin\ServiceRequestController::class, 'updateStatus'])->name('requests.status');
    Route::get('services', [Admin\ServiceController::class, 'index'])->name('services.index');
    Route::get('services/create', [Admin\ServiceController::class, 'create'])->name('services.create');
    Route::put('services/prices-visibility', [Admin\ServiceController::class, 'pricesVisibility'])->name('services.prices-visibility');
    Route::post('services', [Admin\ServiceController::class, 'store'])->name('services.store');
    Route::get('services/{service}/edit', [Admin\ServiceController::class, 'edit'])->name('services.edit');
    Route::put('services/{service}', [Admin\ServiceController::class, 'update'])->name('services.update');
    Route::patch('services/{service}/publish', [Admin\ServiceController::class, 'publish'])->name('services.publish');
    Route::delete('services/{service}', [Admin\ServiceController::class, 'destroy'])->name('services.destroy');
    Route::get('posts', [Admin\PostController::class, 'index'])->name('posts.index');
    Route::get('posts/create', [Admin\PostController::class, 'create'])->name('posts.create');
    Route::post('posts', [Admin\PostController::class, 'store'])->name('posts.store');
    Route::get('posts/{post}/edit', [Admin\PostController::class, 'edit'])->name('posts.edit');
    Route::put('posts/{post}', [Admin\PostController::class, 'update'])->name('posts.update');
    Route::patch('posts/{post}/publish', [Admin\PostController::class, 'publish'])->name('posts.publish');
    Route::delete('posts/{post}', [Admin\PostController::class, 'destroy'])->name('posts.destroy');
    Route::get('books', [Admin\BookController::class, 'index'])->name('books.index');
    Route::get('books/create', [Admin\BookController::class, 'create'])->name('books.create');
    Route::post('books', [Admin\BookController::class, 'store'])->name('books.store');
    Route::get('books/{book}/edit', [Admin\BookController::class, 'edit'])->name('books.edit');
    Route::post('books/{book}', [Admin\BookController::class, 'update'])->name('books.update');
    Route::patch('books/{book}/publish', [Admin\BookController::class, 'publish'])->name('books.publish');
    Route::delete('books/{book}', [Admin\BookController::class, 'destroy'])->name('books.destroy');
    Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
    Route::get('orders/create', [Admin\OrderController::class, 'create'])->name('orders.create');
    Route::post('orders', [Admin\OrderController::class, 'store'])->name('orders.store');
    Route::post('orders/{order}/approve', [Admin\OrderController::class, 'approve'])->name('orders.approve');
    Route::post('orders/{order}/check', [Admin\OrderController::class, 'check'])->name('orders.check');
    Route::post('orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
    Route::post('orders/{order}/resend-receipt', [Admin\OrderController::class, 'resendReceipt'])->name('orders.resend-receipt');
    Route::get('promotions', [Admin\PromotionController::class, 'index'])->name('promotions.index');
    // Before the {campaign} routes so 'free-download' is never read as a campaign id.
    Route::post('promotions/free-download', [Admin\PromotionController::class, 'saveMagnet'])->name('promotions.magnet.save');
    Route::delete('promotions/free-download', [Admin\PromotionController::class, 'removeMagnet'])->name('promotions.magnet.destroy');
    Route::get('promotions/create', [Admin\PromotionController::class, 'create'])->name('promotions.create');
    Route::post('promotions', [Admin\PromotionController::class, 'store'])->name('promotions.store');
    Route::get('promotions/{campaign}', [Admin\PromotionController::class, 'show'])->whereNumber('campaign')->name('promotions.show');
    Route::get('promotions/{campaign}/edit', [Admin\PromotionController::class, 'edit'])->name('promotions.edit');
    Route::put('promotions/{campaign}', [Admin\PromotionController::class, 'update'])->name('promotions.update');
    Route::delete('promotions/{campaign}', [Admin\PromotionController::class, 'destroy'])->name('promotions.destroy');
    Route::post('promotions/{campaign}/send', [Admin\PromotionController::class, 'send'])->name('promotions.send');
    Route::post('promotions/{campaign}/test', [Admin\PromotionController::class, 'test'])->middleware('throttle:6,1')->name('promotions.test');
    Route::post('promotions/{campaign}/duplicate', [Admin\PromotionController::class, 'duplicate'])->name('promotions.duplicate');
    Route::post('promotions/{campaign}/send-to-new', [Admin\PromotionController::class, 'sendToNew'])->name('promotions.send-to-new');
    Route::post('promotions/subscribers', [Admin\SubscriberController::class, 'store'])->middleware('throttle:20,1')->name('subscribers.store');
    Route::post('promotions/subscribers/{subscriber}/unsubscribe', [Admin\SubscriberController::class, 'unsubscribe'])->name('subscribers.unsubscribe');
    Route::post('promotions/subscribers/{subscriber}/confirmation', [Admin\SubscriberController::class, 'resendConfirmation'])->middleware('throttle:20,1')->name('subscribers.confirmation');
    Route::put('promotions/subscribers/{subscriber}/email', [Admin\SubscriberController::class, 'fixEmail'])->middleware('throttle:20,1')->name('subscribers.email');
    Route::delete('promotions/subscribers/{subscriber}', [Admin\SubscriberController::class, 'destroy'])->name('subscribers.destroy');
    Route::get('about', [Admin\AboutController::class, 'edit'])->name('about.edit');
    Route::post('about', [Admin\AboutController::class, 'update'])->name('about.update');
    Route::delete('about/photo', [Admin\AboutController::class, 'destroyPhoto'])->name('about.photo.destroy');
    Route::delete('about/banner', [Admin\AboutController::class, 'destroyBanner'])->name('about.banner.destroy');
    Route::get('testimonials', [Admin\TestimonialController::class, 'index'])->name('testimonials.index');
    Route::post('testimonials', [Admin\TestimonialController::class, 'store'])->name('testimonials.store');
    Route::put('testimonials/{testimonial}', [Admin\TestimonialController::class, 'update'])->name('testimonials.update');
    Route::patch('testimonials/{testimonial}/publish', [Admin\TestimonialController::class, 'publish'])->name('testimonials.publish');
    Route::patch('testimonials/{testimonial}/move', [Admin\TestimonialController::class, 'move'])->name('testimonials.move');
    Route::delete('testimonials/{testimonial}', [Admin\TestimonialController::class, 'destroy'])->name('testimonials.destroy');
    Route::get('availability', [Admin\AvailabilityController::class, 'edit'])->name('availability.edit');
    Route::put('availability', [Admin\AvailabilityController::class, 'update'])->name('availability.update');
    Route::put('availability/window', [Admin\AvailabilityController::class, 'window'])->name('availability.window');
    Route::post('availability/blocked', [Admin\BlockedDateController::class, 'store'])->name('availability.blocked.store');
    Route::delete('availability/blocked/{blockedDate}', [Admin\BlockedDateController::class, 'destroy'])->name('availability.blocked.destroy');
});

require __DIR__.'/settings.php';

// Unknown URLs run through the web middleware (session, signed-in user, shared props)
// so the themed 404 page shows the right header. Must stay the last route.
Route::fallback(fn () => abort(404));
