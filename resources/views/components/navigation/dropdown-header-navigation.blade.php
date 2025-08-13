@props([
    'title' => ['title' => '', 'href' => '#'],
    'items' => []
])

<li class="header__nav-menu-item nav-dropdown" data-dropdown="{{ Str::slug($title['title']) }}">
    <div class="nav-dropdown__trigger">
        <a href="{{ $title['href'] }}">{{ $title['title'] }}</a>
        <span class="nav-dropdown__arrow" aria-hidden="true"></span>
    </div>
    <div class="nav-dropdown__menu" id="dropdown-{{ Str::slug($title['title']) }}">
        <div class="nav-dropdown__content">
            @foreach($items as $item)
                <a class="nav-dropdown__link" href="{{ $item['href'] }}">
                    <img class="nav-dropdown__img" src="{{ $item['img'] }}" alt="{{ $item['title'] }}">
                    <span class="nav-dropdown__title">{{ $item['title'] }}</span>
                </a>
            @endforeach
        </div>
    </div>
</li>
