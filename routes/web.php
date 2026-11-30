<?php

use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\BrandController as AdminBrandController;
use App\Http\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\InquiryController;
use App\Http\Controllers\QuoteController;
use Illuminate\Support\Facades\Route;

Route::get('/',                       [CatalogController::class, 'home'])->name('home');

Route::get('/shop',                   [CatalogController::class, 'shop'])->name('shop.index');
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

Route::get('/admin/login',  [AdminAuthController::class, 'showLogin'])->middleware('guest')->name('login');
Route::post('/admin/login', [AdminAuthController::class, 'login'])->middleware('guest')->name('admin.login.submit');
Route::post('/admin/logout', [AdminAuthController::class, 'logout'])->middleware('auth')->name('admin.logout');

Route::prefix('admin')->middleware('auth')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/products');
    Route::resource('products', AdminProductController::class)->except('show');
    Route::resource('brands', AdminBrandController::class)->except('show');
    Route::resource('categories', AdminCategoryController::class)->except('show');
});
