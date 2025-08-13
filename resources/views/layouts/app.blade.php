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

    <!-- Шрифты -->
    <link rel="stylesheet" href="{{ asset('assets/fonts/Onest/fonts.css') }}">

    <!-- Styles & Scripts -->
		@unless(app()->environment('testing'))
			@vite(['resources/scss/app.scss', 'resources/js/app.ts', 'resources/vue/main.ts'])
		@endunless
    @stack('styles')
</head>
<body class="page-layout" role="document">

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
</body>
</html>
