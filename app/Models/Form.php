<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class Form extends Model
{
    use HasFactory;

    /**
     * Атрибуты, которые можно массово присваивать.
     */
    protected $fillable = [
        'name',
        'phone',
        'email',
        'user_id',
        'data',
    ];

    /**
     * Атрибуты, которые должны быть приведены к определенным типам.
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'data' => 'array',
    ];

    /**
     * Отношение к пользователю.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Получить URL файла спецификации.
     */
    public function getSpecificationFileUrlAttribute(): ?string
    {
        $specificationPath = $this->data['specification_file_s3_path'] ?? null;
        if (!$specificationPath) {
            return null;
        }

        $s3BaseUrl = config('filesystems.disks.s3.url');
        return $s3BaseUrl ? rtrim($s3BaseUrl, '/') . '/' . $specificationPath : null;
    }

    /**
     * Получить URL файла реквизитов.
     */
    public function getRequisitesFileUrlAttribute(): ?string
    {
        $requisitesPath = $this->data['requisites_file_s3_path'] ?? null;
        if (!$requisitesPath) {
            return null;
        }

        $s3BaseUrl = config('filesystems.disks.s3.url');
        return $s3BaseUrl ? rtrim($s3BaseUrl, '/') . '/' . $requisitesPath : null;
    }

    /**
     * Получить форматированное время создания в московском часовом поясе.
     */
    public function getFormattedCreatedAtAttribute(): string
    {
        return $this->created_at->setTimezone('Europe/Moscow')->format('d.m.Y H:i:s') . ' (МСК)';
    }

    /**
     * Получить форматированное время обновления в московском часовом поясе.
     */
    public function getFormattedUpdatedAtAttribute(): string
    {
        return $this->updated_at->setTimezone('Europe/Moscow')->format('d.m.Y H:i:s') . ' (МСК)';
    }

    /**
     * Проверить, есть ли файл спецификации.
     */
    public function hasSpecificationFile(): bool
    {
        return !empty($this->data['specification_file_s3_path'] ?? null);
    }

    /**
     * Проверить, есть ли файл реквизитов.
     */
    public function hasRequisitesFile(): bool
    {
        return !empty($this->data['requisites_file_s3_path'] ?? null);
    }

    /**
     * Получить все файлы заявки.
     */
    public function getFiles(): array
    {
        $files = [];

        if ($this->hasSpecificationFile()) {
            $files['specification'] = [
                'original_name' => $this->data['specification_file_original_name'] ?? null,
                's3_path' => $this->data['specification_file_s3_path'] ?? null,
                'url' => $this->specification_file_url,
            ];
        }

        if ($this->hasRequisitesFile()) {
            $files['requisites'] = [
                'original_name' => $this->data['requisites_file_original_name'] ?? null,
                's3_path' => $this->data['requisites_file_s3_path'] ?? null,
                'url' => $this->requisites_file_url,
            ];
        }

        return $files;
    }

    /**
     * Получить сообщение из данных.
     */
    public function getMessageAttribute(): ?string
    {
        return $this->data['message'] ?? null;
    }

    /**
     * Установить сообщение в данные.
     */
    public function setMessageAttribute(?string $value): void
    {
        $data = $this->data ?? [];
        $data['message'] = $value;
        $this->data = $data;
    }

    /**
     * Получить оригинальное имя файла спецификации.
     */
    public function getSpecificationFileOriginalNameAttribute(): ?string
    {
        return $this->data['specification_file_original_name'] ?? null;
    }

    /**
     * Получить путь к файлу спецификации в S3.
     */
    public function getSpecificationFileS3PathAttribute(): ?string
    {
        return $this->data['specification_file_s3_path'] ?? null;
    }

    /**
     * Получить оригинальное имя файла реквизитов.
     */
    public function getRequisitesFileOriginalNameAttribute(): ?string
    {
        return $this->data['requisites_file_original_name'] ?? null;
    }

    /**
     * Получить путь к файлу реквизитов в S3.
     */
    public function getRequisitesFileS3PathAttribute(): ?string
    {
        return $this->data['requisites_file_s3_path'] ?? null;
    }
}
