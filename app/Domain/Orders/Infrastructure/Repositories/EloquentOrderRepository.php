<?php

namespace App\Domain\Orders\Infrastructure\Repositories;

use App\Domain\Orders\Domain\Entities\Order;
use App\Domain\Orders\Domain\Enums\OrderStatus;
use App\Domain\Orders\Domain\Repositories\OrderRepositoryInterface;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;

class EloquentOrderRepository implements OrderRepositoryInterface
{
    public function findById(int $id): ?Order
    {
        return Order::find($id);
    }

    public function findByOrderNumber(string $orderNumber): ?Order
    {
        return Order::where('order_number', $orderNumber)->first();
    }

    public function findByUser(User $user, array $filters = []): LengthAwarePaginator
    {
        $query = Order::where('user_id', $user->id)
            ->with(['items.product'])
            ->orderBy('created_at', 'desc');

        return $this->applyFiltersAndPaginate($query, $filters);
    }

    public function findBySession(string $sessionId, array $filters = []): LengthAwarePaginator
    {
        $query = Order::where('session_id', $sessionId)
            ->with(['items.product'])
            ->orderBy('created_at', 'desc');

        return $this->applyFiltersAndPaginate($query, $filters);
    }

    public function findByStatus(OrderStatus $status, array $filters = []): LengthAwarePaginator
    {
        $query = Order::where('status', $status)
            ->with(['user', 'items.product'])
            ->orderBy('created_at', 'desc');

        return $this->applyFiltersAndPaginate($query, $filters);
    }

    public function findAll(array $filters = []): LengthAwarePaginator
    {
        $query = Order::with(['user', 'items.product'])
            ->orderBy('created_at', 'desc');

        return $this->applyFiltersAndPaginate($query, $filters);
    }

    public function create(Order $order): Order
    {
        $order->save();
        return $order;
    }

    public function update(Order $order): Order
    {
        $order->save();
        return $order;
    }

    public function delete(Order $order): bool
    {
        return $order->delete();
    }

    public function getOrderStatistics(array $filters = []): array
    {
        $query = Order::query();
        
        $this->applyDateFilters($query, $filters);

        return [
            'total_orders' => $query->count(),
            'total_amount' => $query->sum('total_amount'),
            'by_status' => $query->selectRaw('status, COUNT(*) as count, SUM(total_amount) as amount')
                ->groupBy('status')
                ->get()
                ->keyBy('status')
                ->toArray(),
            'by_delivery_type' => $query->selectRaw('delivery_type, COUNT(*) as count')
                ->groupBy('delivery_type')
                ->get()
                ->keyBy('delivery_type')
                ->toArray(),
            'average_order_value' => $query->avg('total_amount'),
        ];
    }

    private function applyFiltersAndPaginate($query, array $filters): LengthAwarePaginator
    {
        $this->applyDateFilters($query, $filters);
        $this->applyStatusFilter($query, $filters);
        $this->applyDeliveryTypeFilter($query, $filters);
        $this->applyAmountFilter($query, $filters);
        $this->applySearchFilter($query, $filters);

        $perPage = $filters['per_page'] ?? 15;
        return $query->paginate($perPage);
    }

    private function applyDateFilters($query, array $filters): void
    {
        if (isset($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }
    }

    private function applyStatusFilter($query, array $filters): void
    {
        if (isset($filters['status'])) {
            if (is_array($filters['status'])) {
                $query->whereIn('status', $filters['status']);
            } else {
                $query->where('status', $filters['status']);
            }
        }
    }

    private function applyDeliveryTypeFilter($query, array $filters): void
    {
        if (isset($filters['delivery_type'])) {
            $query->where('delivery_type', $filters['delivery_type']);
        }
    }

    private function applyAmountFilter($query, array $filters): void
    {
        if (isset($filters['min_amount'])) {
            $query->where('total_amount', '>=', $filters['min_amount']);
        }

        if (isset($filters['max_amount'])) {
            $query->where('total_amount', '<=', $filters['max_amount']);
        }
    }

    private function applySearchFilter($query, array $filters): void
    {
        if (isset($filters['search']) && !empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                  ->orWhere('customer_email', 'like', "%{$search}%")
                  ->orWhere('customer_phone', 'like', "%{$search}%")
                  ->orWhereRaw("CONCAT(customer_first_name, ' ', customer_last_name) LIKE ?", ["%{$search}%"]);
            });
        }
    }
}