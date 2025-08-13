export class ShowcaseInitializer {
    public initialize(): void {
      console.log('Инициализация fallback слайдеров (showcase)')
      this.initializeProgressiveSliders()
      this.initializeCategoriesMarquee()
      this.initializeProductSliders()
    }
  
    private initializeProgressiveSliders(): void {
      // Категорийный слайдер (горизонтальный, кнопки, доступность)
      const catSliders = document.querySelectorAll('[data-vue="ProgressiveSlider"]')
      catSliders.forEach(container => this.enhanceSlider(container))
    }
  
    private enhanceSlider(container: Element): void {
      // Проверяем, не является ли контейнер Vue компонентом
      if (container.hasAttribute('data-vue-component')) {
        console.log('showcase: пропускаю Vue компонент', container.getAttribute('data-vue-component'))
        return
      }
  
      const viewportEl = container.querySelector('.slider__viewport') as HTMLElement | null
      const prevBtnEl = container.querySelector('.slider__btn--prev') as HTMLButtonElement | null
      const nextBtnEl = container.querySelector('.slider__btn--next') as HTMLButtonElement | null
  
      if (!viewportEl || !prevBtnEl || !nextBtnEl) return
  
      const viewport = viewportEl as HTMLElement
      const prevBtn = prevBtnEl as HTMLButtonElement
      const nextBtn = nextBtnEl as HTMLButtonElement
  
      const maxScrollLeft = (el: HTMLElement) => {
        return el.scrollWidth - el.clientWidth
      }
  
      const updateButtons = () => {
        const max = maxScrollLeft(viewport)
        prevBtn.disabled = viewport.scrollLeft <= 0
        nextBtn.disabled = viewport.scrollLeft >= max - 1
      }
  
      const slideBy = (delta: number) => {
        const nextLeft = Math.max(0, Math.min(maxScrollLeft(viewport), viewport.scrollLeft + delta))
        viewport.scrollTo({ left: nextLeft, behavior: 'smooth' })
        window.setTimeout(updateButtons, 250)
      }
  
      prevBtn.addEventListener('click', () => slideBy(-(viewport.clientWidth || 320)))
      nextBtn.addEventListener('click', () => slideBy((viewport.clientWidth || 320)))
      viewport.addEventListener('scroll', () => updateButtons(), { passive: true })
      window.addEventListener('resize', () => updateButtons())
  
      // Инициализация
      updateButtons()
    }
  
    private initializeCategoriesMarquee(): void {
      // Автопрокрутка категорий (marquee) - только для НЕ Vue компонентов
      const marquees = document.querySelectorAll('.slider-categories__content')
      
      marquees.forEach(wrapper => {
        // Проверяем, не является ли родитель Vue компонентом
        const parent = wrapper.closest('[data-vue-component]')
        if (parent) {
          return
        }
  
        this.setupMarqueeAnimation(wrapper as HTMLElement)
      })
    }
  
    private setupMarqueeAnimation(wrapper: HTMLElement): void {
      const container = wrapper.closest('.slider-categories__container') as HTMLElement | null
      if (!container) return
  
      let position = 0
      let speed = 0.6
      let animationId: number | null = null
  
      const step = () => {
        // Не прокручиваем, если контент не шире контейнера
        if (wrapper.scrollWidth <= container.clientWidth) {
          wrapper.style.transform = 'translateX(0)'
          animationId = requestAnimationFrame(step)
          return
        }
        
        position -= speed
        const half = wrapper.scrollWidth / 2
        if (Math.abs(position) >= half) position = 0
        wrapper.style.transform = `translateX(${position}px)`
        animationId = requestAnimationFrame(step)
      }
      
      container.addEventListener('mouseenter', () => { speed = 0.3 })
      container.addEventListener('mouseleave', () => { speed = 0.6 })
      
      // Запускаем анимацию только если это НЕ Vue компонент
      animationId = requestAnimationFrame(step)
      console.log('showcase: запущена fallback автопрокрутка для категорий')
      
      // Очистка анимации при необходимости
      const cleanup = () => {
        if (animationId) {
          cancelAnimationFrame(animationId)
          animationId = null
        }
      }
      
      // Добавляем обработчик для очистки при размонтировании
      container.addEventListener('remove', cleanup)
      container.addEventListener('DOMNodeRemoved', cleanup)
    }
  
    private initializeProductSliders(): void {
      // Слайдер товаров (по 4 карточки, петля) - только для НЕ Vue компонентов
      const productSliders = document.querySelectorAll('[data-slider-products]')
      
      productSliders.forEach(slider => {
        // Проверяем, не является ли родитель Vue компонентом
        const parent = slider.closest('[data-vue-component]')
        if (parent) {
          console.log('showcase: пропускаю слайдер товаров для Vue компонента')
          return
        }
  
        this.setupProductSlider(slider as HTMLElement)
      })
    }
  
    private setupProductSlider(container: HTMLElement): void {
      const itemsEl = container.querySelector('.slider-card__items') as HTMLElement | null
      const prev = container.querySelector('.slider-card__btn--prev') as HTMLButtonElement | null
      const next = container.querySelector('.slider-card__btn--next') as HTMLButtonElement | null
      
      if (!itemsEl || !prev || !next) return
      
      const items = itemsEl as HTMLElement
      const cardsToShow = 5
      const cards = Array.from(items.querySelectorAll('.product-card'))
      const total = cards.length
      let index = 0
  
      const update = () => {
        if (total <= 0) return
        const cardWidthPercent = 100 / total
        const offset = -(index * cardWidthPercent)
        items.style.transform = `translateX(${offset}%)`
      }
  
      const nextSlide = () => {
        index = index + cardsToShow
        if (index >= total) index = 0
        update()
      }
  
      const prevSlide = () => {
        index = index - cardsToShow
        if (index < 0) index = Math.max(0, total - cardsToShow)
        update()
      }
  
      prev.addEventListener('click', prevSlide)
      next.addEventListener('click', nextSlide)
      update()
    }
  }
  