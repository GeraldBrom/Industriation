@extends('layouts.app')

@section('title', 'Избранные товары')

@php
$breadcrumbs = [
    ['label' => 'Главная', 'url' => '/'],
    ['label' => 'Избранные товары', 'url' => null]
];

@endphp

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

@endsection