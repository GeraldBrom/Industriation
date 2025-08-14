<?php

use Illuminate\Support\Facades\Route;

// Страница с информацией о компании
Route::get('/about', function () {
    return view('pages.static-page.company.about');
})->name('about');

// Страница с контактной информацией
Route::get('/contacts', function () {
    return view('pages.static-page.company.contacts');
})->name('contacts');

// Страница с информацией о доставке
Route::get('/delivery', function () {
    return view('pages.static-page.delivery.delivery');
})->name('delivery');

// Страница с информацией для юридических лиц
Route::get('/for-ul', function () {
    return view('pages.static-page.delivery.inc');
})->name('for-ul');

// Страница с информацией о заказе
Route::get('/order', function () {
    return view('pages.static-page.delivery.order');
})->name('order');

// Страница с информацией об оплате
Route::get('/payment', function () {
    return view('pages.static-page.delivery.payment');
})->name('payment');

// Страница с информацией о персональных данных
Route::get('/personal', function () {
    return view('pages.static-page.delivery.personal');
})->name('personal');

// Страница с информацией о возврате
Route::get('/refund', function () {
    return view('pages.static-page.delivery.refund');
})->name('refund');

// Страница с информацией о конфиденциальности
Route::get('/privacy', function () {
    return view('pages.static-page.delivery.privacy');
})->name('privacy');

// Страница с информацией о сертификатах
Route::get('/sertificates', function () {
    return view('pages.static-page.company.sertificates');
})->name('sertificates');

// Страница с информацией о сертификатах
Route::get('/rekvizity', function () {
    return view('pages.static-page.company.requisites');
})->name('rekvizity');

// Страница с пользовательское соглашение
Route::get('/terms', function () {
    return view('pages.static-page.terms');
})->name('terms');


