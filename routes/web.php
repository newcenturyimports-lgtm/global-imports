<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PhotoStudioController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\StripeWebhookController;
use Illuminate\Support\Facades\Route;

// The catalogue IS the landing page. A separate marketing home page put a
// scroll between arriving and seeing a product, which is the opposite of what
// this site is for.
Route::get('/',                       [CatalogController::class, 'shop'])->name('home');

// Kept so older links, bookmarks and anything Google already indexed still
// land somewhere real instead of 404ing.
Route::permanentRedirect('/shop', '/')->name('shop.index');
Route::get('/shop/category/{slug}',   [CatalogController::class, 'category'])->name('shop.category');
Route::get('/shop/brand/{slug}',      [CatalogController::class, 'brand'])->name('shop.brand');
Route::get('/product/{slug}',         [CatalogController::class, 'product'])->name('product.show');

Route::view('/our-story', 'pages.our-story')->name('our-story');

Route::view('/refunds', 'pages.policies.refunds')->name('policies.refunds');
Route::view('/pickup-delivery', 'pages.policies.pickup')->name('policies.pickup');
Route::view('/privacy', 'pages.policies.privacy')->name('policies.privacy');
Route::view('/terms', 'pages.policies.terms')->name('policies.terms');

Route::get('/wholesale',              [InquiryController::class, 'showWholesale'])->name('wholesale');
Route::get('/contact',                [InquiryController::class, 'showContact'])->name('contact');
Route::get('/inquire/{product?}',     [InquiryController::class, 'showInquire'])->name('inquire');
Route::post('/inquire',               [InquiryController::class, 'submit'])->name('inquire.submit');
Route::get('/thanks',                 [InquiryController::class, 'thanks'])->name('inquire.thanks');

Route::get('/quote',                  [QuoteController::class, 'show'])->name('quote.show');
Route::post('/quote',                 [QuoteController::class, 'submit'])->name('quote.submit');
Route::post('/order/whatsapp',         [QuoteController::class, 'whatsapp'])->middleware('throttle:10,1')->name('whatsapp.order');

Route::post('/checkout',              [CheckoutController::class, 'start'])->middleware('throttle:10,1')->name('checkout.start');
Route::get('/checkout/success',       [CheckoutController::class, 'success'])->name('checkout.success');

// Called by Stripe, not a browser, so it is exempt from CSRF (bootstrap/app.php)
// and trusted only after its signature checks out.
Route::post('/stripe/webhook',        StripeWebhookController::class)->name('stripe.webhook');

/* ============== Admin ============== */

// The admin lives on an unguessable prefix rather than /admin, so the login
// form isn't sitting on the one URL every scanner tries first. Route names
// still start with "admin.", so nothing outside this block cares what it is.
$adminPrefix = 'newcadp';

Route::get($adminPrefix.'/login',  [AdminAuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post($adminPrefix.'/login', [AdminAuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('admin.login.submit');
Route::post($adminPrefix.'/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

Route::prefix($adminPrefix)->middleware('auth')->name('admin.')->group(function () use ($adminPrefix) {
    Route::redirect('/', '/'.$adminPrefix.'/inquiries');
    Route::get('inquiries/export', [AdminInquiryController::class, 'export'])->name('inquiries.export');
    Route::post('inquiries/test-email', [AdminInquiryController::class, 'testEmail'])->middleware('throttle:5,1')->name('inquiries.test-email');
    Route::resource('inquiries', AdminInquiryController::class)->only(['index', 'show']);
    Route::post('inquiries/{inquiry}/handled', [AdminInquiryController::class, 'toggleHandled'])->name('inquiries.handled');
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show']);
    Route::post('orders/{order}/collected', [AdminOrderController::class, 'collected'])->name('orders.collected');
    Route::resource('products', AdminProductController::class)->except('show');

    Route::get('photos', [PhotoStudioController::class, 'index'])->name('photos.index');
    Route::post('photos', [PhotoStudioController::class, 'store'])->name('photos.store');
    Route::get('photos/{photo}', [PhotoStudioController::class, 'show'])->name('photos.show');
    Route::post('photos/{photo}/enhance', [PhotoStudioController::class, 'enhance'])->middleware('throttle:10,1')->name('photos.enhance');
    Route::post('photos/{photo}/approve', [PhotoStudioController::class, 'approve'])->name('photos.approve');
    Route::post('photos/{photo}/reject', [PhotoStudioController::class, 'reject'])->name('photos.reject');
    Route::get('photos/{photo}/{which}', [PhotoStudioController::class, 'file'])->whereIn('which', ['original', 'enhanced'])->name('photos.file');
    Route::resource('brands', AdminBrandController::class)->except('show');
    Route::resource('categories', AdminCategoryController::class)->except('show');
});
