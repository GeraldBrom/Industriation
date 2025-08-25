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
        'message',
        'user_id',
        'specification_file_original_name',
        'specification_file_s3_path',
        'requisites_file_original_name',
        'requisites_file_s3_path',
    ];

    /**
     * Атрибуты, которые должны быть приведены к определенным типам.
     */
    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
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
        if (!$this->specification_file_s3_path) {
            return null;
        }

        $s3BaseUrl = config('filesystems.disks.s3.url');
        return $s3BaseUrl ? rtrim($s3BaseUrl, '/') . '/' . $this->specification_file_s3_path : null;
    }

    /**
     * Получить URL файла реквизитов.
     */
    public function getRequisitesFileUrlAttribute(): ?string
    {
        if (!$this->requisites_file_s3_path) {
            return null;
        }

        $s3BaseUrl = config('filesystems.disks.s3.url');
        return $s3BaseUrl ? rtrim($s3BaseUrl, '/') . '/' . $this->requisites_file_s3_path : null;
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
        return !empty($this->specification_file_s3_path);
    }

    /**
     * Проверить, есть ли файл реквизитов.
     */
    public function hasRequisitesFile(): bool
    {
        return !empty($this->requisites_file_s3_path);
    }

    /**
     * Получить все файлы заявки.
     */
    public function getFiles(): array
    {
        $files = [];

        if ($this->hasSpecificationFile()) {
            $files['specification'] = [
                'original_name' => $this->specification_file_original_name,
                's3_path' => $this->specification_file_s3_path,
                'url' => $this->specification_file_url,
            ];
        }

        if ($this->hasRequisitesFile()) {
            $files['requisites'] = [
                'original_name' => $this->requisites_file_original_name,
                's3_path' => $this->requisites_file_s3_path,
                'url' => $this->requisites_file_url,
            ];
        }

        return $files;
    }
}
