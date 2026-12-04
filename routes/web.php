<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\QuoteController;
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

Route::get('/wholesale',              [InquiryController::class, 'showWholesale'])->name('wholesale');
Route::get('/contact',                [InquiryController::class, 'showContact'])->name('contact');
Route::get('/inquire/{product?}',     [InquiryController::class, 'showInquire'])->name('inquire');
Route::post('/inquire',               [InquiryController::class, 'submit'])->name('inquire.submit');
Route::get('/thanks',                 [InquiryController::class, 'thanks'])->name('inquire.thanks');

Route::get('/quote',                  [QuoteController::class, 'show'])->name('quote.show');
Route::post('/quote',                 [QuoteController::class, 'submit'])->name('quote.submit');

/* ============== Admin ============== */

// The admin lives on an unguessable prefix rather than /admin, so the login
// form isn't sitting on the one URL every scanner tries first. Route names
// still start with "admin.", so nothing outside this block cares what it is.
$adminPrefix = 'newcadp';

Route::get($adminPrefix.'/login',  [AdminAuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post($adminPrefix.'/login', [AdminAuthController::class, 'login'])->middleware('guest')->name('admin.login.submit');
Route::post($adminPrefix.'/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

Route::prefix($adminPrefix)->middleware('auth')->name('admin.')->group(function () use ($adminPrefix) {
    Route::redirect('/', '/'.$adminPrefix.'/products');
    Route::resource('products', AdminProductController::class)->except('show');
    Route::resource('brands', AdminBrandController::class)->except('show');
    Route::resource('categories', AdminCategoryController::class)->except('show');
});
