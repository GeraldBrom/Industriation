@props(['navigation' => [], 'currentUrl' => '', 'activeItemId' => null])

<nav class="navigation-static">
  <ul class="navigation-static__list">
    @foreach($navigation as $item)
      @php
        // Проверяем активное состояние элемента
        $isActive = false;
        
        // Если есть явно указанный активный элемент
        if (isset($item['isActive']) && $item['isActive']) {
          $isActive = true;
        }
        // Или если ID элемента совпадает с активным ID
        elseif (isset($item['id']) && isset($activeItemId) && $item['id'] === $activeItemId) {
          $isActive = true;
        }
        // Или если текущий URL содержит href элемента (для якорных ссылок)
        elseif (isset($item['href']) && str_contains($currentUrl, $item['href'])) {
          $isActive = true;
        }
        
        $activeClass = $isActive ? 'navigation-static__item--active' : '';
        $linkActiveClass = $isActive ? 'navigation-static__link--active' : '';
      @endphp
      
      <li class="navigation-static__item {{ $activeClass }}">
        <a 
          href="{{ $item['href'] }}" 
          class="navigation-static__link {{ $linkActiveClass }}"
        >
          {{ $item['title'] }}
        </a>
      </li>
    @endforeach
  </ul>
</nav>
