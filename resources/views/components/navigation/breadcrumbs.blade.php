@props(['items' => []])

<nav class="breadcrumbs" aria-label="Хлебные крошки">
  <ol class="breadcrumbs__list">
    @foreach($items as $index => $item)
      @php
        $isLast = $index === count($items) - 1;
        $ariaCurrent = $isLast ? 'page' : null;
      @endphp
      
      <li class="breadcrumbs__item" @if($ariaCurrent) aria-current="{{ $ariaCurrent }}" @endif>
        @if(!$isLast && isset($item['url']))
          <a class="breadcrumbs__link" href="{{ $item['url'] }}">{{ $item['label'] }}</a>
        @else
          <span class="breadcrumbs__link" aria-disabled="true">{{ $item['label'] }}</span>
        @endif
        
        <span class="breadcrumbs__separator" aria-hidden="true">
          <i class="breadcrumbs__icon"></i>
        </span>
      </li>
    @endforeach
  </ol>
</nav>
