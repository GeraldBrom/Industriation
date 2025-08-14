<style>
/* Критические стили для предотвращения FOUC */
:root {
  --color-light: #ffffff;
  --color-grey-light: #e5e5e5;
  --color-text-secondary: #666;
  --color-brand: #007bff;
  --font-size-base: 14px;
  --margin-20: 20px;
  --gap-24: 24px;
  --gap-40: 40px;
  --transition-base: 0.3s ease;
}

/* Критические стили для header */
.header__sticky {
  position: relative;
  z-index: 1000;
  background: var(--color-light);
  width: 100%;
}

.header__sticky--scrolled {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  z-index: 1000;
  box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
  border-bottom: 1px solid var(--color-grey-light);
  background: var(--color-light);
  width: 100%;
}

.header__sticky-placeholder {
  display: none;
  height: 0;
  transition: height 0.3s ease;
}

.header__sticky-placeholder--active {
  display: block;
}

/* Критические стили для слайдеров */
.slider-categories__container {
  overflow: hidden;
  width: 100%;
  position: relative;
  height: auto;
  min-height: 40px;
  margin-bottom: 10px;
  padding: 3px 0;
  /* Важные стили для правильного overflow */
  max-width: 100%;
  box-sizing: border-box;
}

.slider-categories__content {
  display: flex;
  white-space: nowrap;
  will-change: transform;
  transform: translateX(0);
  transition: transform 0.3s ease-out;
  /* Важные стили для предотвращения обрезания */
  min-width: max-content;
  width: max-content;
  position: relative;
  z-index: 1;
}

.slider-categories__item {
  flex-shrink: 0;
  flex-grow: 0;
  margin: 1px 3px;
  /* Важные стили для предотвращения сжатия */
  min-width: fit-content;
  width: auto;
}

.slider-categories__item:last-child {
  margin-right: 0;
}

.slider-categories__link {
  display: block;
  padding: 4px 12px;
  text-decoration: none;
  background: #fff;
  border-radius: 6px;
  border: 1px solid var(--color-grey-light);
  color: #333;
  font-size: 11px;
  transition: all 0.3s ease;
  white-space: nowrap;
  /* Важные стили для предотвращения обрезания */
  overflow: visible;
  text-overflow: clip;
  min-width: fit-content;
}

.slider-categories__link:hover {
  background: #e0e0e0;
  color: #000;
  transform: translateY(-1px);
  box-shadow: 0 1px 3px rgba(0,0,0,0.1);
}

.slider-categories__link:active {
  transform: translateY(0);
}

.slider-card {
  position: relative;
}

.slider-card__container {
  display: flex;
  align-items: center;
  position: relative;
  max-width: 100%;
}

.slider-card__viewport {
  overflow: hidden;
  width: 100%;
}

.slider-card__items {
  display: flex;
  transition: transform 0.8s ease-in-out;
  width: auto;
}

.slider-card__btn {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  background: rgba(255, 255, 255, 0.9);
  border: 1px solid #ddd;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  font-weight: bold;
  color: #333;
  cursor: pointer;
  opacity: 0;
  transition: opacity 0.3s ease;
}

.slider-card__btn--prev {
  left: -20px;
}

.slider-card__btn--next {
  right: -20px;
}

.slider-card__btn:hover {
  background: rgba(255, 255, 255, 1);
  box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

.slider-card:hover .slider-card__btn {
  opacity: 1;
}

/* Базовые стили для предотвращения FOUC */
.page-layout__header {
  min-height: 80px;
}

.page-layout__main {
  min-height: 400px;
}

/* Скрытие контента до полной загрузки стилей */
.js-loading {
  visibility: hidden;
}

.js-loading.js-loaded {
  visibility: visible;
}

/* Плавные переходы для всех элементов */
* {
  transition: opacity 0.2s ease, transform 0.2s ease;
}

/* Базовые стили для изображений */
img {
  max-width: 100%;
  height: auto;
  display: block;
}

/* Базовые стили для кнопок */
button {
  cursor: pointer;
  border: none;
  background: none;
  font-family: inherit;
}

/* Базовые стили для ссылок */
a {
  text-decoration: none;
  color: inherit;
}

/* Стили для Vue компонента слайдера */
.slider-categories-vue-component {
  display: contents; /* Не создает дополнительный блок */
  width: 100%;
  height: 100%;
}
</style>
