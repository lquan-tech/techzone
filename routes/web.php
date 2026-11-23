<?php

use App\Http\Controllers\Account\OrderController;
use App\Http\Controllers\Account\ProfileController;
use App\Http\Controllers\Admin\ProductController as AdminProductController;
use App\Http\Controllers\Admin\ProductImageController as AdminProductImageController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\SocialController;
use App\Http\Controllers\Storefront\AssistantController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\PostController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/tim-kiem', [ProductController::class, 'search'])->name('search');
Route::get('/api/search/suggestions', [SearchController::class, 'suggestions'])->name('search.suggestions');
Route::get('/danh-muc/{category}', [CategoryController::class, 'show'])->name('category.show');
Route::get('/san-pham/{product}', [ProductController::class, 'show'])->name('product.show');
Route::post('/san-pham/{product}/danh-gia', [ReviewController::class, 'store'])
    ->middleware('throttle:15,1')
    ->name('product.reviews.store');
Route::get('/bai-viet/{post}', [PostController::class, 'show'])->name('post.show');

Route::post('/api/assistant/chat', [AssistantController::class, 'chat'])
    ->middleware('throttle:30,1')
    ->name('assistant.chat');

Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');
Route::post('/gio-hang/them/{product}', [CartController::class, 'add'])->name('cart.add');
Route::patch('/gio-hang/{item}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/gio-hang/{item}', [CartController::class, 'remove'])->name('cart.remove');

Route::get('/thanh-toan', [CheckoutController::class, 'index'])->name('checkout.index');
Route::post('/thanh-toan', [CheckoutController::class, 'store'])
    ->middleware('throttle:10,1')
    ->name('checkout.store');
Route::get('/dat-hang-thanh-cong/{code}', [CheckoutController::class, 'success'])->name('checkout.success');

Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [LoginController::class, 'show'])->name('login');
    Route::post('/dang-nhap', [LoginController::class, 'store'])->middleware('throttle:login');
    Route::get('/dang-ky', [RegisterController::class, 'show'])->name('register');
    Route::post('/dang-ky', [RegisterController::class, 'store'])->middleware('throttle:10,1');

    Route::get('/auth/{provider}/redirect', [SocialController::class, 'redirect'])
        ->middleware('throttle:20,1')
        ->name('social.redirect');
    Route::get('/auth/{provider}/callback', [SocialController::class, 'callback'])
        ->middleware('throttle:20,1')
        ->name('social.callback');
});

Route::post('/dang-xuat', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan', [ProfileController::class, 'show'])->name('account.profile');
    Route::put('/tai-khoan', [ProfileController::class, 'update'])->name('account.profile.update');
    Route::put('/tai-khoan/doi-mat-khau', [ProfileController::class, 'updatePassword'])->name('account.password.update');
    Route::get('/tai-khoan/don-hang', [OrderController::class, 'index'])->name('account.orders');
});

Route::middleware(['auth', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::redirect('/', '/admin/san-pham');

        Route::get('/san-pham', [AdminProductController::class, 'index'])->name('products.index');

        Route::get('/san-pham/{product}/anh', [AdminProductImageController::class, 'edit'])->name('products.images');
        Route::post('/san-pham/{product}/anh', [AdminProductImageController::class, 'store'])->name('products.images.store');
        Route::delete('/san-pham/{product}/anh/{image}', [AdminProductImageController::class, 'destroy'])->name('products.images.destroy');

        Route::get('/danh-gia', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/danh-gia/{review}/trang-thai', [AdminReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::delete('/danh-gia/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });
