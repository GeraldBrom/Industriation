@props([
    'title' => ['title' => '', 'href' => '#'],
    'items' => []
])

<li class="header__nav-menu-item nav-dropdown" data-dropdown="{{ Str::slug($title['title']) }}">
    <div class="nav-dropdown__trigger">
        <a href="{{ $title['href'] }}">{{ $title['title'] }}</a>
        <span class="nav-dropdown__arrow" aria-hidden="true"></span>
    </div>
    <div class="nav-dropdown__menu nav-dropdown__menu--two-columns" id="dropdown-{{ Str::slug($title['title']) }}">
        <div class="nav-dropdown__content nav-dropdown__content--two-columns">
            @php
                $totalItems = count($items);
                $itemsPerColumn = ceil($totalItems / 2);
                $column1 = array_slice($items, 0, $itemsPerColumn);
                $column2 = array_slice($items, $itemsPerColumn);
            @endphp
            
            <div class="nav-dropdown__column">
                @foreach($column1 as $item)
                    <a class="nav-dropdown__link" href="{{ $item['href'] }}">
                        <img class="nav-dropdown__img" src="{{ $item['img'] }}" alt="{{ $item['title'] }}">
                        <span class="nav-dropdown__title">{{ $item['title'] }}</span>
                    </a>
                @endforeach
            </div>
            
            @if(count($column2) > 0)
                <div class="nav-dropdown__column">
                    @foreach($column2 as $item)
                        <a class="nav-dropdown__link" href="{{ $item['href'] }}">
                            <img class="nav-dropdown__img" src="{{ $item['img'] }}" alt="{{ $item['title'] }}">
                            <span class="nav-dropdown__title">{{ $item['title'] }}</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</li>
