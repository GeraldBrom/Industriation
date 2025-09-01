<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Промышленная Автоматизация')</title>
    
    {{-- Advanced viewport --}}
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="HandheldFriendly" content="true">
    <meta name="MobileOptimized" content="width">
    
    {{-- Core Web Vitals  --}}
    <meta name="dns-prefetch-control" content="on">
    <meta name="accept-ch" content="DPR, Viewport-Width, Width, Save-Data">
    <meta name="format-detection" content="telephone=no">
    
    {{-- Theme and PWA optimization --}}
    <meta name="theme-color" content="#1a1a1a" media="(prefers-color-scheme: dark)">
    <meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="@yield('title', 'Промышленная Автоматизация')">

    <!-- Favicon -->
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ @filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ @filemtime(public_path('favicon.ico')) }}">

    {{-- Meta tags optimized --}}
    <meta name="description" content="@yield('description', 'Интернет-магазин промышленной автоматизации - фитинги, трубки, распределители, пневмоцилиндры и другое оборудование.')">
    <meta name="keywords" content="@yield('keywords', 'промышленная автоматизация, фитинги, пневматика, гидравлика')">
    
    {{-- Voice search optimization --}}
    <meta name="voice-search" content="enabled">
    <meta name="voice-intent" content="@yield('voice_intent', 'промышленная автоматизация, купить оборудование, интернет магазин')">
    <meta name="question-answer" content="@yield('question_answer', 'Где купить промышленное оборудование? В интернет-магазине Промышленная Автоматизация - официальный поставщик.')">
    <meta name="local-business" content="true">
    
    {{-- E-E-A-T signals--}}
    <meta name="author" content="@yield('author', '{{ config("organization.name") }}')">
    <meta name="expertise" content="@yield('expertise', 'Промышленная автоматизация, официальный поставщик промышленного оборудования')">
    <meta name="trustworthiness" content="@yield('trustworthiness', 'Интернет-магазин с {{ date("Y") - 2014 }} лет опыта работы')">
    <meta name="content-freshness" content="{{ now()->toISOString() }}">
    
    {{-- Advanced robots meta --}}
    <meta name="robots" content="@yield('robots', 'index, follow, max-snippet:150, max-image-preview:large, max-video-preview:-1')">
    <meta name="googlebot" content="@yield('googlebot', 'index, follow, max-snippet:150, max-image-preview:large, max-video-preview:-1')">
    <meta name="bingbot" content="index, follow">
    
    {{-- Canonical URL --}}
    <link rel="canonical" href="@yield('canonical', request()->url())">
    
    {{-- Alternate language support --}}
    <link rel="alternate" hreflang="ru" href="{{ request()->url() }}">
    
    {{-- Open Graph optimized 
        --}}
    @php
        $pageTitle = $__env->yieldContent('title') ?: 'Промышленная Автоматизация';
        $pageDescription = $__env->yieldContent('description') ?: 'Интернет-магазин промышленной автоматизации';
        $ogTitle = $__env->yieldContent('og_title') ?: $pageTitle;
        $ogDescription = $__env->yieldContent('og_description') ?: $pageDescription;
        $defaultOgImage = asset(config('organization.logo.url', 'assets/icons/main_logo.svg'));
    @endphp
    
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', $defaultOgImage)">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="@yield('og_image_alt', 'Промышленная Автоматизация - логотип')">
    <meta property="og:site_name" content="{{ config('organization.name', 'Промышленная Автоматизация') }}">
    <meta property="og:locale" content="ru_RU">
    
    {{-- Twitter Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    <meta name="twitter:image" content="@yield('og_image', $defaultOgImage)">

    <!-- JSON-LD Structured Data -->
    @stack('structured_data')

    {{-- DNS prefetch for external resources --}}
    <link rel="dns-prefetch" href="//fonts.googleapis.com">
    <link rel="dns-prefetch" href="//www.google-analytics.com">
    <link rel="dns-prefetch" href="//www.googletagmanager.com">
    <link rel="dns-prefetch" href="//mc.yandex.ru">
    
    {{-- Preconnect для критично важных внешних ресурсов --}}
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    
    {{-- Preload критических ресурсов для Core Web Vitals --}}
    <link rel="preload" href="{{ asset('assets/fonts/Onest/Onest-VariableFont_wght.ttf') }}" as="font" type="font/ttf" crossorigin fetchpriority="high">
    <link rel="preload" href="{{ asset('assets/fonts/Onest/static/Onest-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/Onest/static/Onest-Medium.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/Roboto/Roboto-VariableFont_wdth,wght.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/Roboto/static/Roboto-Regular.ttf') }}" as="font" type="font/ttf" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/Roboto/static/Roboto-Medium.ttf') }}" as="font" type="font/ttf" crossorigin>
    
    {{-- Preload критических SVG иконок с приоритетом --}}
    <link rel="preload" href="{{ asset('assets/icons/basket.svg') }}" as="image" type="image/svg+xml" fetchpriority="high">
    <link rel="preload" href="{{ asset('assets/icons/cart.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/icons/search.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/icons/main_logo.svg') }}" as="image" type="image/svg+xml" fetchpriority="high">
    
    {{-- Preload CSS/JS для улучшения FCP и LCP --}}
    @unless(app()->environment('testing'))
        @php
            $manifest = @json_decode(file_get_contents(public_path('build/manifest.json')), true);
            if ($manifest) {
                $cssFile = $manifest['resources/scss/app.scss']['file'] ?? null;
                $jsFile = $manifest['resources/js/app.ts']['file'] ?? null;
            }
        @endphp
        @if(isset($cssFile))
            <link rel="preload" href="{{ asset('build/' . $cssFile) }}" as="style" fetchpriority="high">
        @endif
        @if(isset($jsFile))
            <link rel="preload" href="{{ asset('build/' . $jsFile) }}" as="script">
        @endif
    @endunless

    {{-- Critical CSS inline для мгновенного рендеринга --}}
    <style>
        .page-layout{min-height:100vh;display:flex;flex-direction:column}
        .page-layout__main{flex:1}
        .js-loading{visibility:hidden}
        .js-loaded{visibility:visible}
        body{font-family:Onest,system-ui,-apple-system,sans-serif;margin:0;padding:0}
        .visually-hidden{position:absolute!important;width:1px!important;height:1px!important;padding:0!important;margin:-1px!important;overflow:hidden!important;clip:rect(0,0,0,0)!important;white-space:nowrap!important;border:0!important}
    </style>

    {{-- Шрифты загружаются с display=swap для оптимизации --}}

    <link rel="stylesheet" href="{{ asset('assets/fonts/Roboto/fonts.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('assets/fonts/Roboto/fonts.css') }}"></noscript>

    <!-- Styles & Scripts -->
		@unless(app()->environment('testing'))
			@vite(['resources/scss/app.scss', 'resources/js/app.ts', 'resources/vue/main.ts'])
		@endunless
    @stack('styles')
</head>
<body class="page-layout js-loading">

    <header class="page-layout__header">
        @include('partials.common.header')
    </header>

    <main id="main-content" class="page-layout__main" tabindex="-1">
        <div class="container">
            @yield('content')
        </div>
    </main>

    <footer class="page-layout__footer">
        @include('partials.common.footer')
    </footer>

    @stack('scripts')
    
    {{-- App Configuration for Vue --}}
    <script id="app-config" type="application/json">
        {!! json_encode([
            'imagesBaseUrl' => config('app.images_base_url'),
            'csrfToken' => csrf_token(),
            'locale' => app()->getLocale()
        ]) !!}
    </script>
    <script>
        window.appConfig = JSON.parse(document.getElementById('app-config').textContent);
    </script>
    
    {{-- Minimal FOUC prevention--}}
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            document.body.classList.remove('js-loading');
            document.body.classList.add('js-loaded');
        });
    </script>
</body>
</html>
