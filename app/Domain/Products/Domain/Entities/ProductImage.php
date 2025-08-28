<?php

declare(strict_types=1);

namespace App\Domain\Products\Domain\Entities;

class ProductImage
{
    public function __construct(
        private int $id,
        private int $productId,
        private string $url,
        private string $alt,
        private bool $isPrimary = false,
        private int $sortOrder = 0,
        private ?\DateTimeImmutable $createdAt = null,
        private ?\DateTimeImmutable $updatedAt = null
    ) {
        if (empty($url)) {
            throw new \InvalidArgumentException('URL изображения не может быть пустым');
        }

        if (empty($alt)) {
            throw new \InvalidArgumentException('Alt текст не может быть пустым');
        }

        $this->createdAt = $createdAt ?? new \DateTimeImmutable;
        $this->updatedAt = $updatedAt ?? new \DateTimeImmutable;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function getProductId(): int
    {
        return $this->productId;
    }

    public function getUrl(): string
    {
        return $this->url;
    }

    public function getAlt(): string
    {
        return $this->alt;
    }

    public function isPrimary(): bool
    {
        return $this->isPrimary;
    }

    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setPrimary(bool $isPrimary): void
    {
        $this->isPrimary = $isPrimary;
        $this->updatedAt = new \DateTimeImmutable;
    }

    public function updateUrl(string $url): void
    {
        if (empty($url)) {
            throw new \InvalidArgumentException('URL изображения не может быть пустым');
        }

        $this->url = $url;
        $this->updatedAt = new \DateTimeImmutable;
    }

    public function updateAlt(string $alt): void
    {
        if (empty($alt)) {
            throw new \InvalidArgumentException('Alt текст не может быть пустым');
        }

        $this->alt = $alt;
        $this->updatedAt = new \DateTimeImmutable;
    }

    public function updateSortOrder(int $sortOrder): void
    {
        $this->sortOrder = $sortOrder;
        $this->updatedAt = new \DateTimeImmutable;
    }

    /**
     * Генерирует полный URL для изображения
     *
     * @param  string|null  $placeholder  Путь к placeholder изображению
     */
    public function getFullUrl(?string $placeholder = null): string
    {
        return self::generateImageUrl($this->url, $placeholder);
    }

    /**
     * Статический метод для генерации URL изображения товара
     *
     * @param  string|null  $imagePath  Путь к изображению
     * @param  string|null  $placeholder  Путь к placeholder изображению
     */
    public static function generateImageUrl(?string $imagePath, ?string $placeholder = null): string
    {
        if (empty($imagePath)) {
            return $placeholder ?: self::getAssetUrl('assets/images/product-placeholder.jpg');
        }

        // Если путь уже содержит полный URL, возвращаем как есть
        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return $imagePath;
        }

        // Если путь начинается с /, убираем его
        $imagePath = ltrim($imagePath, '/');

        // Получаем базовый URL для изображений из env
        $baseUrl = env('IMAGES_BASE_URL', config('app.url').'/storage');

        return rtrim($baseUrl, '/').'/'.$imagePath;
    }

    /**
     * Генерирует URL для изображения категории
     *
     * @param  string|null  $imagePath  Путь к изображению
     * @param  string|null  $placeholder  Путь к placeholder изображению
     */
    public static function generateCategoryImageUrl(?string $imagePath, ?string $placeholder = null): string
    {
        return self::generateImageUrl($imagePath, $placeholder ?: self::getAssetUrl('assets/images/category-placeholder.jpg'));
    }

    /**
     * Генерирует URL для файла
     *
     * @param  string|null  $filePath  Путь к файлу
     */
    public static function generateFileUrl(?string $filePath): ?string
    {
        if (empty($filePath)) {
            return null;
        }

        // Если путь уже содержит полный URL, возвращаем как есть
        if (str_starts_with($filePath, 'http://') || str_starts_with($filePath, 'https://')) {
            return $filePath;
        }

        // Если путь начинается с /, убираем его
        $filePath = ltrim($filePath, '/');

        // Получаем базовый URL для файлов из env
        $baseUrl = env('FILES_BASE_URL', config('app.url').'/storage');

        return rtrim($baseUrl, '/').'/'.$filePath;
    }

    /**
     * Вспомогательный метод для генерации URL ассетов
     */
    private static function getAssetUrl(string $path): string
    {
        $appUrl = config('app.url', 'http://localhost');

        return rtrim($appUrl, '/').'/'.ltrim($path, '/');
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'url' => $this->url,
            'full_url' => $this->getFullUrl(),
            'alt' => $this->alt,
            'is_primary' => $this->isPrimary,
            'sort_order' => $this->sortOrder,
        ];
    }
}
