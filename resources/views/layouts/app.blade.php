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
    <meta name="robots" content="@yield('robots', 'noindex, nofollow, noarchive, nosnippet, noimageindex, nocache')">
    <meta name="googlebot" content="@yield('googlebot', 'noindex, nofollow, noarchive, nosnippet, noimageindex')">
    <meta name="bingbot" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="yandex" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="slurp" content="noindex, nofollow, noarchive, nosnippet">
    <meta name="duckduckbot" content="noindex, nofollow, noarchive, nosnippet">

    {{-- Additional protection meta tags --}}
    <meta name="referrer" content="no-referrer">
    <meta name="format-detection" content="telephone=no,email=no,address=no,date=no,url=no">
    <meta name="google" content="nositelinkssearchbox">
    <meta name="google" content="notranslate">
    <meta name="robots" content="noindex,nofollow,noarchive,nosnippet,noimageindex,nocache,noodp,noydir">
    <meta http-equiv="cache-control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="pragma" content="no-cache">
    <meta http-equiv="expires" content="0">
    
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
    
    {{-- Preload критических SVG иконок с приоритетом --}}
    <link rel="preload" href="{{ asset('assets/icons/cart/cart.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/icons/ui/search.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/icons/user/login.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('/assets/icons/ui/plus.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('/assets/icons/ui/loading-btn.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('/assets/icons/ui/filter.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('/assets/icons/compare/compare-modal.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('/assets/icons/catalog/inc-modal.svg') }}" as="image" type="image/svg+xml">
    <link rel="preload" href="{{ asset('assets/icons/logo/main_logo.svg') }}" as="image" type="image/svg+xml" fetchpriority="high">
    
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

    {{-- Шрифты загружаются с display=swap для оптимизации --}}

    <link rel="stylesheet" href="{{ asset('assets/fonts/Roboto/fonts.css') }}" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="{{ asset('assets/fonts/Roboto/fonts.css') }}"></noscript>

    <!-- Styles & Scripts -->
		@unless(app()->environment('testing'))
			@vite(['resources/js/cache-init.js', 'resources/scss/app.scss', 'resources/js/app.ts', 'resources/vue/main.ts'])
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
