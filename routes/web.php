<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ArtworkController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PagesController;
use App\Http\Controllers\PriceController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProofController;
use App\Http\Controllers\QuoteController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', [PagesController::class, 'home'])->name('home');
Route::get('/products', [ProductController::class, 'index'])->name('products');
Route::get('/pricing', [PagesController::class, 'pricing'])->name('pricing');
Route::get('/sample-kit', [PagesController::class, 'sampleKit'])->name('sample-kit');
Route::post('/sample-kit', [PagesController::class, 'addSampleKit'])->name('sample-kit.add');
Route::get('/our-work', [PagesController::class, 'gallery'])->name('gallery');
Route::get('/blog', [PagesController::class, 'blog'])->name('blog');
Route::get('/blog/{slug}', [PagesController::class, 'post'])->name('blog.show');
Route::get('/faq', [PagesController::class, 'faq'])->name('faq');
Route::get('/contact', [PagesController::class, 'contact'])->name('contact');
Route::post('/contact', [PagesController::class, 'contactSend'])->middleware('throttle:6,1')->name('contact.send');
Route::get('/lang/{locale}', [PagesController::class, 'lang'])->name('lang');

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap']);
Route::get('/robots.txt', [SitemapController::class, 'robots']);

// Pricing + configurator
Route::post('/price', PriceController::class)->middleware('throttle:120,1')->name('price');
Route::get('/template/{product:slug}/{size}', [ProductController::class, 'template'])->name('template');

// Quotes / RFQ
Route::get('/get-quote', [QuoteController::class, 'create'])->name('quote.create');
Route::post('/get-quote', [QuoteController::class, 'store'])->middleware('throttle:8,1')->name('quote.store');
Route::get('/get-quote/thanks/{token}', [QuoteController::class, 'thanks'])->name('quote.thanks');
Route::post('/quote/save', [QuoteController::class, 'saveFromConfigurator'])->middleware('throttle:30,1')->name('quote.save');
Route::get('/quote/{token}', [QuoteController::class, 'show'])->name('quote.show');
Route::get('/quote/{token}/pdf', [QuoteController::class, 'pdf'])->name('quote.pdf');
Route::post('/quote/{token}/accept', [QuoteController::class, 'accept'])->name('quote.accept');
Route::post('/quote/{token}/cart', [QuoteController::class, 'addToCart'])->name('quote.cart');

// Cart + checkout
Route::get('/cart', [CartController::class, 'show'])->name('cart');
Route::post('/cart/add', [CartController::class, 'add'])->middleware('throttle:60,1')->name('cart.add');
Route::post('/cart/coupon', [CartController::class, 'coupon'])->middleware('throttle:20,1')->name('cart.coupon');
Route::post('/cart/city', [CartController::class, 'city'])->name('cart.city');
Route::patch('/cart/{id}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{id}', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/{id}/artwork', [CartController::class, 'artwork'])->middleware('throttle:30,1')->name('cart.artwork');
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');

// Orders (token links — no login needed)
Route::get('/order/{token}', [OrderController::class, 'success'])->name('order.success');
Route::post('/order/{token}/payment', [OrderController::class, 'uploadPayment'])->middleware('throttle:15,1')->name('order.payment');
Route::post('/order/{token}/artwork', [OrderController::class, 'uploadArtwork'])->middleware('throttle:15,1')->name('order.artwork');
Route::get('/track', [OrderController::class, 'trackForm'])->name('track');
Route::post('/track', [OrderController::class, 'trackLookup'])->middleware('throttle:10,1')->name('track.lookup');
Route::get('/track/{token}', [OrderController::class, 'trackShow'])->name('track.show');
Route::post('/track/{token}/review', [OrderController::class, 'review'])->middleware('throttle:5,1')->name('order.review');
Route::get('/reorder/{token}', [OrderController::class, 'reorder'])->name('reorder');
Route::get('/invoice/{order:token}', [OrderController::class, 'invoice'])->middleware('signed')->name('invoice');

// Proof approval (token link — no login)
Route::get('/proof/{token}', [ProofController::class, 'show'])->name('proof.show');
Route::post('/proof/{token}/approve', [ProofController::class, 'approve'])->middleware('throttle:10,1')->name('proof.approve');
Route::post('/proof/{token}/changes', [ProofController::class, 'changes'])->middleware('throttle:10,1')->name('proof.changes');

// Private files (signed URLs only)
Route::middleware('signed')->group(function () {
    Route::get('/files/artwork/{artwork}', [ArtworkController::class, 'file'])->name('artwork.file');
    Route::get('/files/payment/{payment}', [ArtworkController::class, 'payment'])->name('payment.file');
    Route::get('/files/quote/{quote}', [ArtworkController::class, 'quoteFile'])->name('quote.file');
});

// Customer account
Route::prefix('account')->group(function () {
    Route::get('/login', [AccountController::class, 'login'])->name('account.login');
    Route::post('/login', [AccountController::class, 'request'])->middleware('throttle:6,1')->name('account.request');
    Route::post('/login/order', [AccountController::class, 'viaOrder'])->middleware('throttle:6,1')->name('account.order');
    Route::get('/verify', [AccountController::class, 'verifyForm'])->name('account.verify');
    Route::post('/verify', [AccountController::class, 'verify'])->middleware('throttle:10,1')->name('account.verify.post');
    Route::get('/magic/{customer}', [AccountController::class, 'magic'])->middleware('signed')->name('account.magic');
    Route::middleware('auth:customer')->group(function () {
        Route::get('/', [AccountController::class, 'dashboard'])->name('account.dashboard');
        Route::post('/addresses', [AccountController::class, 'addAddress'])->name('account.address.add');
        Route::delete('/addresses/{id}', [AccountController::class, 'deleteAddress'])->name('account.address.delete');
        Route::post('/logout', [AccountController::class, 'logout'])->name('account.logout');
    });
});
Route::get('/my-account', fn () => redirect()->route('account.dashboard'))->name('account');

// Admin two-factor (TOTP) — enforced by EnsureTwoFactor on the Filament panel
Route::prefix('admin-security')->middleware('auth:web')->group(function () {
    Route::get('/setup', [\App\Http\Controllers\Admin\TwoFactorController::class, 'setup'])->name('admin.2fa.setup');
    Route::post('/setup', [\App\Http\Controllers\Admin\TwoFactorController::class, 'confirm'])->name('admin.2fa.confirm');
    Route::get('/challenge', [\App\Http\Controllers\Admin\TwoFactorController::class, 'challenge'])->name('admin.2fa.challenge');
    Route::post('/challenge', [\App\Http\Controllers\Admin\TwoFactorController::class, 'verify'])->middleware('throttle:20,1')->name('admin.2fa.verify');
    Route::post('/logout', [\App\Http\Controllers\Admin\TwoFactorController::class, 'logout'])->name('admin.2fa.logout');
});

// Products, industry pages, policies, city landing pages — keep last
Route::get('/{slug}', [PagesController::class, 'resolve'])->where('slug', '[a-z0-9\-]+')->name('page');
