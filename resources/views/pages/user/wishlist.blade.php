@extends('layouts.app')

@section('title', 'Избранные товары')

@php
use Illuminate\Support\Facades\Auth;

$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Избранные товары', 'url' => null]
];
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<div class="wishlist-page">
    <div class="container">
        <div class="wishlist-header">
            <h1 class="wishlist-title">Избранные товары</h1>
            <div class="wishlist-actions">
                <div data-vue-component="BtnClearWishlist" 
                     data-aria-label="Очистить избранное"
                     class="wishlist-clear-btn">
                </div>
            </div>
        </div>

        <div class="wishlist-content">
            <!-- Vue компонент для всех пользователей (авторизация определяется по токену) -->
            <div data-vue-component="WishlistPage">
                <!-- Fallback контент для случая, когда JavaScript отключен -->
                <div class="wishlist-loading">
                    <div class="loading-spinner"></div>
                    <p>Загрузка избранных товаров...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
