<?php

use Illuminate\Support\Facades\Route;

Route::get('/cart', function () {
    return view('pages.user.cart.cart');
})->name('cart');

Route::get('/compare', function () {
    return view('pages.user.compare.compare');
})->name('compare');

Route::get('/wishlist', function () {
    return view('pages.user.wishlist.wishlist');
})->name('wishlist');