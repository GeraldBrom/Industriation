@extends('layouts.app')

@section('title', 'Сравнение товаров')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Сравнение товаров', 'url' => null]
];
@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<div class="compare-page">
    <div class="container">
        <div class="compare-content">
            <!-- Vue компонент для всех пользователей (авторизация определяется по токену) -->
            <div data-vue-component="ComparePage">
                <!-- Fallback контент для случая, когда JavaScript отключен -->
                <div class="compare-loading">
                    <div class="loading-spinner"></div>
                    <p>Загрузка товаров для сравнения...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection