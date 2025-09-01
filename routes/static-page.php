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

// Документация
Route::get('/documentation', [App\Http\Controllers\DocumentationController::class, 'index'])->name('documentation');
Route::get('/documentation-product', [App\Http\Controllers\DocumentationController::class, 'products'])->name('documentation.products');
Route::get('/technical', [App\Http\Controllers\DocumentationController::class, 'technical'])->name('documentation.technical');
Route::get('/booklets', [App\Http\Controllers\DocumentationController::class, 'booklets'])->name('documentation.booklets');
Route::get('/questionnaire', [App\Http\Controllers\DocumentationController::class, 'questionnaire'])->name('documentation.questionnaire');
Route::get('/declarations', [App\Http\Controllers\DocumentationController::class, 'declarations'])->name('documentation.declarations');
