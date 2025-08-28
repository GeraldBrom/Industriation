<?php

namespace App\Domain\Orders\Domain\Repositories;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    public function findById(int $id): ?Order;
    
    public function findByOrderNumber(string $orderNumber): ?Order;
    
    public function findByUser(User $user, array $filters = []): LengthAwarePaginator;
    
    public function findBySession(string $sessionId, array $filters = []): LengthAwarePaginator;
    
    public function findByStatus(OrderStatus $status, array $filters = []): LengthAwarePaginator;
    
    public function findAll(array $filters = []): LengthAwarePaginator;
    
    public function create(Order $order): Order;
    
    public function update(Order $order): Order;
    
    public function delete(Order $order): bool;
    
    public function getOrderStatistics(array $filters = []): array;
}