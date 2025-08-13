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

@endsection