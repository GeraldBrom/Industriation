<?php

declare(strict_types=1);

namespace App\Domain\Orders\Infrastructure\Services;

use App\Domain\Orders\Domain\Entities\Order;
use Illuminate\Support\Facades\Mail;

class OrderEmailNotificationService
{
    /**
     * Отправляет уведомления о новом заказе (клиенту и админу)
     */
    public function sendOrderNotifications(Order $order): bool
    {
        try {
            $orderData = $this->prepareOrderData($order);
            
            // Отправляем подтверждение клиенту
            $customerEmailSent = $this->sendCustomerConfirmation($orderData);
            
            // Отправляем уведомление админу
            $adminEmailSent = $this->sendAdminNotification($orderData);
            
            return $customerEmailSent || $adminEmailSent;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Отправляет подтверждение заказа клиенту
     */
    private function sendCustomerConfirmation(array $orderData): bool
    {
        try {
            Mail::send('emails.orders.customer-order-confirmation', ['order' => $orderData], function ($message) use ($orderData) {
                $message->to($orderData['customer_email'], $orderData['customer_first_name'] . ' ' . $orderData['customer_last_name'])
                        ->subject('Подтверждение заказа №' . $orderData['order_number'] . ' - Промышленная автоматизация')
                        ->from(config('mail.from.address'), config('mail.from.name'));
            });
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Отправляет уведомление о новом заказе админу
     */
    private function sendAdminNotification(array $orderData): bool
    {
        try {
            $adminEmail = config('contact.admin_email', 'admin@industriation.ru');
            
            Mail::send('emails.orders.admin-new-order', ['order' => $orderData], function ($message) use ($orderData, $adminEmail) {
                $message->to($adminEmail, 'Администратор')
                        ->subject('🚨 НОВЫЙ ЗАКАЗ №' . $orderData['order_number'] . ' - ТРЕБУЕТ ВНИМАНИЯ!')
                        ->from(config('mail.from.address'), config('mail.from.name'))
                        ->priority(1); // Высокий приоритет
            });
            
            return true;
            
        } catch (\Exception $e) {
            return false;
        }
    }
    
    /**
     * Подготавливает данные заказа для email шаблонов
     */
    private function prepareOrderData(Order $order): array
    {

        $itemsData = [];
        $totalAmount = $order->total_amount;
        

        if (!$order->relationLoaded('items')) {
            $order->load(['items.product']);
        }
        
        foreach ($order->items as $item) {
            $itemsData[] = [
                'product_name' => $item->product_name ?? ($item->product->name ?? 'Неизвестный товар'),
                'product_article' => $item->product_sku ?? ($item->product->sku ?? ''),
                'quantity' => $item->quantity,
                'unit' => 'шт.',
                'price' => $item->unit_price,
                'total' => $item->total_price,
            ];
        }
        
        return [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'status' => $order->status->value,
            'status_label' => $order->status->getLabel(),
            'created_at' => $order->created_at->format('Y-m-d H:i:s'),
            'total_amount' => $totalAmount,
            'items' => $itemsData,
            
            // Данные клиента
            'customer_first_name' => $order->customer_first_name,
            'customer_last_name' => $order->customer_last_name,
            'customer_phone' => $order->customer_phone,
            'customer_email' => $order->customer_email,
            'customer_inn' => $order->customer_inn,
            'customer_kpp' => $order->customer_kpp,
            
            // Данные доставки
            'delivery_type' => $order->delivery_type->value,
            'delivery_type_label' => $order->delivery_type->getLabel(),
            'delivery_city' => $order->delivery_city,
            'delivery_address' => $order->delivery_address,
            
            // Дополнительные данные
            'notes' => $order->notes,
            'user_id' => $order->user_id,
        ];
    }
}
