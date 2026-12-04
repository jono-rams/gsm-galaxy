<?php

use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminOrderController;
use App\Http\Controllers\Admin\AdminProductController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CheckoutPaymentController;
use App\Http\Controllers\CheckoutSuccessController;
use App\Http\Controllers\CompareController;
use App\Http\Controllers\DetailController;
use App\Http\Controllers\LoyaltyController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\WizardController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes();

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])->name('home');

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->name('home.index');

Route::get('/store', [ProductController::class, 'index'])->name('store.index');
Route::get('/shop', [ProductController::class, 'index'])->name('shop.index');

Route::get('/details/{id}', [DetailController::class, 'index'])->name('store.details');
Route::get('/shop/details/{id}', [DetailController::class, 'index'])->name('shop.details');

Route::get('/compare', [CompareController::class, 'index'])->name('compare.index');
Route::post('/compare/add/{id}', [CompareController::class, 'add'])->name('compare.add');
Route::delete('/compare/remove/{id}', [CompareController::class, 'remove'])->name('compare.remove');
Route::post('/compare/clear', [CompareController::class, 'clear'])->name('compare.clear');

Route::get('/wizard', [WizardController::class, 'index'])->name('wizard.index');
Route::get('/wizard/results', [WizardController::class, 'results'])->name('wizard.results');
Route::post('/wizard/recommend', [WizardController::class, 'recommend'])->name('wizard.recommend');
Route::post('/wizard/reset', [WizardController::class, 'reset'])->name('wizard.reset');

Route::get('/contact', [App\Http\Controllers\ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [App\Http\Controllers\ContactController::class, 'store'])->name('contact.store');

Route::post('/chatbot/query', [ChatbotController::class, 'query'])->name('chatbot.query');

Route::middleware(['auth'])->group(function () {
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');

    Route::put('/cart', [CartController::class, 'store'])->name('cart.store');

    Route::patch('/cart/{id}', [CartController::class, 'update'])->name('cart.update');

    Route::get('/cart/add/{id}', [CartController::class, 'addToCartFromStore'])->name('cart.addfromstorepage');

    Route::delete('/cart/{id}', [CartController::class, 'destroy'])->name('cart.destroy');

    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');

    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');

    Route::post('/checkout/points', [CheckoutController::class, 'points'])->name('checkout.points');

    Route::post('/checkout/payment/{payment}/1', [CheckoutPaymentController::class, 'index'])->name('checkout.stripe');

    Route::get('/checkout/{payment}/testing', [CheckoutPaymentController::class, 'index'])->name('checkout.success.testing');

    Route::get('/checkout/success/{id}', [CheckoutSuccessController::class, 'index'])->name('checkout.success');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');

    Route::get('/orders/{id}/confirmation', [CheckoutSuccessController::class, 'index'])->name('orders.confirmation');

    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    Route::get('/loyalty', [LoyaltyController::class, 'index'])->name('loyalty.dashboard');

    Route::get('/profile', [LoyaltyController::class, 'index'])->name('profile.index');

    Route::post('/loyalty/reviews', [LoyaltyController::class, 'storeReview'])->name('loyalty.reviews.store');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');

    Route::get('/inventory', [AdminProductController::class, 'index'])->name('products.index');
    Route::get('/inventory/create', [AdminProductController::class, 'create'])->name('products.create');
    Route::post('/inventory', [AdminProductController::class, 'store'])->name('products.store');
    Route::get('/inventory/{product}/edit', [AdminProductController::class, 'edit'])->name('products.edit');
    Route::put('/inventory/{product}', [AdminProductController::class, 'update'])->name('products.update');
    Route::delete('/inventory/{product}', [AdminProductController::class, 'destroy'])->name('products.destroy');

    Route::post('/inventory/{product}/variants', [AdminProductController::class, 'storeVariant'])->name('products.variants.store');
    Route::delete('/inventory/{product}/variants/{variant}', [AdminProductController::class, 'destroyVariant'])->name('products.variants.destroy');

    Route::get('/orders', [AdminOrderController::class, 'index'])->name('orders.index');
    Route::patch('/orders/{order}/status', [AdminOrderController::class, 'updateStatus'])->name('orders.status');
});

include 'filament-routes.php';
