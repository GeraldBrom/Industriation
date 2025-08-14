<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Промышленная Автоматизация')</title>

    <!-- Favicon -->
    <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ @filemtime(public_path('favicon.ico')) }}" sizes="any">
    <link rel="shortcut icon" type="image/x-icon" href="{{ asset('favicon.ico') }}?v={{ @filemtime(public_path('favicon.ico')) }}">

    <!-- Meta tags -->
    <meta name="description" content="@yield('description', 'Интернет-магазин промышленной автоматизации - фитинги, трубки, распределители, пневмоцилиндры и другое оборудование.')">
    <meta name="keywords" content="@yield('keywords', 'промышленная автоматизация, фитинги, пневматика, гидравлика')">

    <!-- Open Graph -->
    <meta property="og:title" content="@yield('og_title', 'Промышленная Автоматизация')">
    <meta property="og:description" content="@yield('og_description', 'Интернет-магазин промышленной автоматизации')">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">

    <!-- Preload критических ресурсов -->
    <link rel="preload" href="{{ asset('assets/fonts/Onest/fonts.css') }}" as="style">
    <link rel="preload" href="{{ asset('build/assets/app.css') }}" as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ asset('build/assets/app.css') }}"></noscript>

    <!-- Шрифты -->
    <link rel="stylesheet" href="{{ asset('assets/fonts/Onest/fonts.css') }}">

    <!-- Критические стили для предотвращения FOUC -->
    @include('styles.critical')

    <!-- Styles & Scripts -->
		@unless(app()->environment('testing'))
			@vite(['resources/scss/app.scss', 'resources/js/app.ts', 'resources/vue/main.ts'])
		@endunless
    @stack('styles')
</head>
<body class="page-layout js-loading" role="document">

    <header class="page-layout__header container">
        @include('partials.common.header')
    </header>

    <main id="main-content" class="page-layout__main container" role="main" tabindex="-1">
        <div class="page-layout__container">
            @yield('content')
        </div>
    </main>

    <footer class="page-layout__footer">
        @include('partials.common.footer')
    </footer>

    @stack('scripts')
    
    <script>
        // Управление состоянием загрузки для предотвращения FOUC
        document.addEventListener('DOMContentLoaded', function() {
            // Критические стили уже загружены в <head>, поэтому сразу показываем контент
            // Но ждем загрузки основных стилей для полной функциональности
            
            // Быстрая проверка критических стилей
            const checkCriticalStyles = () => {
                const testElement = document.createElement('div');
                testElement.style.position = 'absolute';
                testElement.style.visibility = 'hidden';
                testElement.style.height = '0';
                testElement.style.overflow = 'hidden';
                document.body.appendChild(testElement);
                
                const computedStyle = window.getComputedStyle(testElement);
                const testValue = computedStyle.getPropertyValue('--color-light');
                
                document.body.removeChild(testElement);
                
                return testValue !== '';
            };
            
            // Если критические стили загружены, сразу показываем контент
            if (checkCriticalStyles()) {
                document.body.classList.remove('js-loading');
                document.body.classList.add('js-loaded');
                console.log('FOUC: критические стили загружены, контент показан');
            }
            
            // Ждем загрузки основных стилей для полной функциональности
            const waitForMainStyles = () => {
                // Проверяем, загружены ли основные стили через Vite
                const styleSheets = Array.from(document.styleSheets);
                const hasMainStyles = styleSheets.some(sheet => 
                    sheet.href && sheet.href.includes('app-') && sheet.href.includes('.css')
                );
                
                if (hasMainStyles) {
                    console.log('FOUC: основные стили загружены');
                    // Основные стили загружены, можно инициализировать компоненты
                } else {
                    // Проверяем каждые 100ms
                    setTimeout(waitForMainStyles, 100);
                }
            };
            
            // Запускаем проверку основных стилей
            waitForMainStyles();
        });
    </script>
</body>
</html>
