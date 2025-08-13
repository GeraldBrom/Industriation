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

@endsection