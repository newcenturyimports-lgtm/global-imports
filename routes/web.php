<?php

use App\Http\Controllers\Admin\ActivityController as AdminActivityController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\InquiryController as AdminInquiryController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\PhotoStudioController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\StaffController as AdminStaffController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\ClientLogController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\OrderStatusController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\UberWebhookController;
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

// African Food Discovery: dishes, what they are and how to cook them, with
// the ingredients one tap from the cart. Guides sit under the same roof.
Route::get('/african-food-discovery',                [ContentController::class, 'recipes'])->name('recipes.index');
Route::get('/african-food-discovery/guides/{slug}',  [ContentController::class, 'guide'])->name('guides.show');
Route::get('/african-food-discovery/{slug}',         [ContentController::class, 'recipe'])->name('recipes.show');
Route::permanentRedirect('/recipes', '/african-food-discovery');
Route::get('/african-grocery-store-overland-park', [ContentController::class, 'visit'])->name('visit');
Route::get('/sitemap.xml',            [ContentController::class, 'sitemap'])->name('sitemap');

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

Route::view('/cart', 'cart.show')->name('cart.show');
Route::get('/checkout',               [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout',              [CheckoutController::class, 'start'])->middleware('throttle:10,1')->name('checkout.start');
Route::post('/checkout/delivery-quote', [CheckoutController::class, 'deliveryQuote'])->middleware('throttle:20,1')->name('checkout.delivery-quote');
Route::get('/checkout/success',       [CheckoutController::class, 'success'])->name('checkout.success');
Route::get('/order/{token}',          [OrderStatusController::class, 'show'])->where('token', '[A-Za-z0-9]{40}')->name('order.status');

// Called by Stripe and Uber, not a browser, so they are exempt from CSRF
// (bootstrap/app.php) and trusted only after their signatures check out.
Route::post('/stripe/webhook',        StripeWebhookController::class)->name('stripe.webhook');
Route::post('/uber/webhook',          UberWebhookController::class)->name('uber.webhook');

// Script errors from shoppers' browsers, for the admin's Activity log. Sent
// with sendBeacon from cached pages, so it is CSRF-exempt and throttled instead.
Route::post('/log/client',            ClientLogController::class)->middleware('throttle:10,1')->name('client-log');

/* ============== Admin ============== */

// The admin lives on an unguessable prefix rather than /admin, so the login
// form isn't sitting on the one URL every scanner tries first. Route names
// still start with "admin.", so nothing outside this block cares what it is.
$adminPrefix = 'newcadp';

Route::get($adminPrefix.'/login',  [AdminAuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post($adminPrefix.'/login', [AdminAuthController::class, 'login'])->middleware(['guest', 'throttle:5,1'])->name('admin.login.submit');
Route::post($adminPrefix.'/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

Route::prefix($adminPrefix)->middleware('auth')->name('admin.')->group(function () {
    Route::get('/', [AdminAuthController::class, 'home'])->name('home');

    // Orders: every login, including staff with the "orders only" role.
    Route::resource('orders', AdminOrderController::class)->only(['index', 'show']);
    Route::post('orders/{order}/collected', [AdminOrderController::class, 'collected'])->name('orders.collected');
    Route::post('orders/{order}/ready', [AdminOrderController::class, 'ready'])->name('orders.ready');
    Route::post('orders/{order}/courier', [AdminOrderController::class, 'requestCourier'])->name('orders.courier');
    Route::post('orders/{order}/courier/refresh', [AdminOrderController::class, 'refreshCourier'])->name('orders.courier.refresh');
    Route::post('orders/{order}/courier/cancel', [AdminOrderController::class, 'cancelCourier'])->name('orders.courier.cancel');

    // Everything else is the owner's alone.
    Route::middleware('owner')->group(function () {
        Route::get('inquiries/export', [AdminInquiryController::class, 'export'])->name('inquiries.export');
        Route::post('inquiries/test-email', [AdminInquiryController::class, 'testEmail'])->middleware('throttle:5,1')->name('inquiries.test-email');
        Route::resource('inquiries', AdminInquiryController::class)->only(['index', 'show']);
        Route::post('inquiries/{inquiry}/handled', [AdminInquiryController::class, 'toggleHandled'])->name('inquiries.handled');
        Route::get('activity', [AdminActivityController::class, 'index'])->name('activity.index');
        Route::resource('staff', AdminStaffController::class)->except('show');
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
});
