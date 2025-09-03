@props(['items' => []])

<nav class="breadcrumbs" aria-label="Хлебные крошки" itemscope itemtype="https://schema.org/BreadcrumbList">
  <ol class="breadcrumbs__list">
    @foreach($items as $index => $item)
      @php
        $isLast = $index === count($items) - 1;
        $ariaCurrent = $isLast ? 'page' : null;
        $position = $index + 1;
      @endphp
      
      <li class="breadcrumbs__item" 
          @if($ariaCurrent) aria-current="{{ $ariaCurrent }}" @endif
          itemprop="itemListElement" 
          itemscope 
          itemtype="https://schema.org/ListItem">
        
        <meta itemprop="position" content="{{ $position }}">
        
        @if(!$isLast && isset($item['url']))
          <a class="breadcrumbs__link" 
             href="{{ $item['url'] }}" 
             itemprop="item">
            <span itemprop="name">{{ $item['label'] ?? '' }}</span>
          </a>
        @else
          <span class="breadcrumbs__link" 
                aria-disabled="true" 
                itemprop="item">
            <span itemprop="name">{{ $item['label'] ?? '' }}</span>
          </span>
        @endif
        
        @if(!$isLast)
          <span class="breadcrumbs__separator" aria-hidden="true">
            <img src="/assets/icons/ui/dot-breadcrumbs.svg" alt="" width="4" height="4">
          </span>
        @endif
      </li>
    @endforeach
  </ol>
</nav>
