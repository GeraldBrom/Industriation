# Шрифт Onest

## Описание

Шрифт Onest подключен к проекту и готов к использованию.

## Использование

### CSS переменные

```css
/* Основной шрифт */
font-family: var(--font-onest);

/* Начертания */
font-weight: var(--font-onest-thin); /* 100 */
font-weight: var(--font-onest-extralight); /* 200 */
font-weight: var(--font-onest-light); /* 300 */
font-weight: var(--font-onest-regular); /* 400 */
font-weight: var(--font-onest-medium); /* 500 */
font-weight: var(--font-onest-semibold); /* 600 */
font-weight: var(--font-onest-bold); /* 700 */
font-weight: var(--font-onest-extrabold); /* 800 */
font-weight: var(--font-onest-black); /* 900 */
```

### Прямое использование

```css
/* Основной шрифт */
font-family: "Onest", sans-serif;

/* Начертания */
font-weight: 100; /* Thin */
font-weight: 200; /* ExtraLight */
font-weight: 300; /* Light */
font-weight: 400; /* Regular */
font-weight: 500; /* Medium */
font-weight: 600; /* SemiBold */
font-weight: 700; /* Bold */
font-weight: 800; /* ExtraBold */
font-weight: 900; /* Black */
```

## Примеры использования

### Заголовки

```css
h1,
h2,
h3 {
    font-family: var(--font-onest);
    font-weight: var(--font-onest-bold);
}

h4,
h5,
h6 {
    font-family: var(--font-onest);
    font-weight: var(--font-onest-semibold);
}
```

### Основной текст

```css
p,
span,
div {
    font-family: var(--font-onest);
    font-weight: var(--font-onest-regular);
}
```

### Кнопки

```css
.btn {
    font-family: var(--font-onest);
    font-weight: var(--font-onest-medium);
}
```

## Файлы шрифта

-   `Onest-VariableFont_wght.ttf` - Переменный шрифт (поддерживает все начертания)
-   `static/Onest-Thin.ttf` - Тонкое начертание
-   `static/Onest-ExtraLight.ttf` - Очень светлое начертание
-   `static/Onest-Light.ttf` - Светлое начертание
-   `static/Onest-Regular.ttf` - Обычное начертание
-   `static/Onest-Medium.ttf` - Среднее начертание
-   `static/Onest-SemiBold.ttf` - Полужирное начертание
-   `static/Onest-Bold.ttf` - Жирное начертание
-   `static/Onest-ExtraBold.ttf` - Очень жирное начертание
-   `static/Onest-Black.ttf` - Черное начертание
