<?php

use Illuminate\Support\Facades\Route;

Route::get('/cart', function () {
    return view('pages.user.cart-checkout.cart-checkout');
})->name('cart');

Route::get('/compare', function () {
    return view('pages.user.compare.compare');
})->name('compare');

Route::get('/wishlist', function () {
    return view('pages.user.wishlist.wishlist');
})->name('wishlist');

Route::get('/product/{id}', [App\Domain\Products\Presentation\Controllers\Web\ProductWebController::class, 'show'])->where('id', '[0-9]+')->name('product.show');
