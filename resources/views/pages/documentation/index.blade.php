@extends('layouts.app')

@section('title', 'Документация компании | Промышленная Автоматизация')

@section('meta')
<meta name="description" content="Полная документация компании: техническая документация, брошюры, опросные листы, декларации соответствия и сертификаты качества.">
<meta name="keywords" content="документация, техническая документация, брошюры, опросные листы, декларации, сертификаты, промышленная автоматизация">
<meta property="og:title" content="Документация компании | Промышленная Автоматизация">
<meta property="og:description" content="Полная документация компании: техническая документация, брошюры, опросные листы, декларации соответствия и сертификаты качества.">
<meta property="og:type" content="website">
<meta property="og:url" content="{{ route('documentation') }}">
<link rel="canonical" href="{{ route('documentation') }}">
@endsection

@section('content')
<x-navigation.breadcrumbs :items="$breadcrumbs" />

<section class="documentation-page">
    <header class="documentation-page__header">
        <h1 class="documentation-page__title">Документация</h1>
    </header>
    
    <div class="documentation-page__content">
        <div class="documentation-page__grid">
            <!-- Каталоги продукции -->
            <article class="document-card">
                <a href="{{ route('documentation.products') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Каталоги продукции.png') }}" 
                             alt="Каталоги продукции"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Каталоги продукции</h2>
                    </div>
                </a>
            </article>

            <!-- Техническая документация -->
            <article class="document-card">
                <a href="{{ route('documentation.technical') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Техническая-документация.png') }}" 
                             alt="Техническая документация"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Техническая документация</h2>
                    </div>
                </a>
            </article>

            <!-- Брошюры и буклеты -->
            <article class="document-card">
                <a href="{{ route('documentation.booklets') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Информационные брошюры и буклеты.png') }}" 
                             alt="Информационные брошюры и буклеты"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Брошюры и буклеты</h2>
                    </div>
                </a>
            </article>

            <!-- Опросные листы -->
            <article class="document-card">
                <a href="{{ route('documentation.questionnaire') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Опросные листы.png') }}" 
                             alt="Опросные листы"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Опросные листы</h2>
                    </div>
                </a>
            </article>

            <!-- Декларации -->
            <article class="document-card">
                <a href="{{ route('documentation.declarations') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Деклорации.png') }}" 
                             alt="Декларации соответствия"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Декларации</h2>
                    </div>
                </a>
            </article>

            <!-- Сертификаты -->
            <article class="document-card">
                <a href="{{ route('sertificates') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Сертификаты.png') }}" 
                             alt="Сертификаты качества"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Сертификаты</h2>
                    </div>
                </a>
            </article>

            <!-- Реквизиты -->
            <article class="document-card">
                <a href="{{ route('rekvizity') }}" class="document-card__link">
                    <div class="document-card__preview">
                        <img class="document-card__image" 
                             src="{{ asset('assets/images/documents/documentations/Реквизиты.png') }}" 
                             alt="Реквизиты компании"
                             loading="lazy">
                    </div>
                    
                    <div class="document-card__content">
                        <h2 class="document-card__title">Реквизиты</h2>
                    </div>
                </a>
            </article>
        </div>
    </div>
</section>
@endsection
