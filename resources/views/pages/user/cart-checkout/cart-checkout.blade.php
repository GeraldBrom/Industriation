@extends('layouts.app')

@section('title', 'Оформление заказа')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Корзина', 'url' => null]
];

@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<div class="cart-checkout">
    <div 
        data-cart-page
        @auth
        data-customer-id="{{ auth()->id() }}"
        @endauth
    >
        <!-- Fallback контент для случая, когда JavaScript отключен или Vue не загрузился -->
        <div class="cart-loading">
            <div class="cart-loading__spinner">
                <div class="spinner"></div>
            </div>
            <p class="cart-loading__text">Загрузка корзины...</p>
        </div>
    </div>
</div>

@endsection