import { BaseInitializer } from '../../application/services/BaseInitializer'

export class ShowcaseInitializer extends BaseInitializer {
    protected async doInitialize(): Promise<void> {
      this.initializeComponents();
    }

    protected async doCleanup(): Promise<void> {
      // ShowcaseInitializer не создает Vue компоненты, поэтому очистка не требуется
    }

    private initializeComponents(): void {
      this.initializeProgressiveSliders();
      this.initializeProductSliders();
    }
  
    private initializeProgressiveSliders(): void {
      // Категорийный слайдер (горизонтальный, кнопки, доступность)
      const catSliders = document.querySelectorAll('[data-vue="ProgressiveSlider"]')
      catSliders.forEach(container => this.enhanceSlider(container))
    }
  
    private enhanceSlider(container: Element): void {
      // Проверяем, не является ли контейнер Vue компонентом
      if (container.hasAttribute('data-vue-component')) {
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
  

  
    private initializeProductSliders(): void {
      // Слайдер товаров (по 4 карточки, петля) - только для НЕ Vue компонентов
      const productSliders = document.querySelectorAll('[data-slider-products]')
      
      productSliders.forEach(slider => {
        // Проверяем, не является ли родитель Vue компонентом
        const parent = slider.closest('[data-vue-component]')
        if (parent) {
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
  