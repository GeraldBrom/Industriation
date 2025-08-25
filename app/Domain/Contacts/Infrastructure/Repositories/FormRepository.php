<?php

declare(strict_types=1);

namespace App\Domain\Contacts\Infrastructure\Repositories;

use App\Models\Form;
use App\Models\User;
use Illuminate\Support\Collection;

class FormRepository
{
    /**
     * Создать новую заявку
     */
    public function create(array $data): Form
    {
        return Form::create($data);
    }

    /**
     * Найти пользователя по номеру телефона
     */
    public function findUserByPhone(string $phone): ?User
    {
        // Нормализуем номер телефона - убираем все символы кроме цифр
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        
        // Если номер начинается с 8, заменяем на 7
        if (str_starts_with($normalizedPhone, '8') && strlen($normalizedPhone) === 11) {
            $normalizedPhone = '7' . substr($normalizedPhone, 1);
        }
        
        // Ищем пользователя по разным форматам номера
        return User::where(function ($query) use ($phone, $normalizedPhone) {
            $query->where('phone', $phone) // Точное совпадение
                  ->orWhere('phone', $normalizedPhone) // Только цифры
                  ->orWhere('phone', '+' . $normalizedPhone) // С плюсом
                  ->orWhere('phone', '8' . substr($normalizedPhone, 1)) // Формат с 8
                  ->orWhereRaw('REPLACE(REPLACE(REPLACE(REPLACE(phone, "+", ""), "-", ""), " ", ""), "(", "") = ?', [$normalizedPhone]); // Убираем все символы
        })->first();
    }

    /**
     * Получить заявку по ID
     */
    public function findById(int $id): ?Form
    {
        return Form::with('user')->find($id);
    }

    /**
     * Получить все заявки с пагинацией
     */
    public function getAllPaginated(int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Form::with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Получить заявки пользователя
     */
    public function getByUserId(int $userId, int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Form::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Получить заявки по номеру телефона
     */
    public function getByPhone(string $phone, int $perPage = 15): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return Form::where('phone', $phone)
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    /**
     * Получить статистику заявок
     */
    public function getStatistics(): array
    {
        $total = Form::count();
        $withFiles = Form::whereRaw("JSON_EXTRACT(data, '$.specification_file_s3_path') IS NOT NULL")
            ->orWhereRaw("JSON_EXTRACT(data, '$.requisites_file_s3_path') IS NOT NULL")
            ->count();
        $withoutFiles = $total - $withFiles;

        return [
            'total' => $total,
            'with_files' => $withFiles,
            'without_files' => $withoutFiles,
            'files_percentage' => $total > 0 ? round(($withFiles / $total) * 100, 2) : 0,
        ];
    }

    /**
     * Получить заявки за определенный период
     */
    public function getByDateRange(string $startDate, string $endDate): Collection
    {
        return Form::with('user')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->orderBy('created_at', 'desc')
            ->get();
    }
}

