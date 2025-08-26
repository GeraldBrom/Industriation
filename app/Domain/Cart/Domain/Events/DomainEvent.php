<?php

namespace App\Domain\Cart\Domain\Events;

use DateTimeImmutable;

interface DomainEvent
{
    /**
     * Время когда произошло событие
     */
    public function occurredOn(): DateTimeImmutable;
    
    /**
     * Уникальный идентификатор события
     */
    public function eventId(): string;
    
    /**
     * Название события для логирования/отладки
     */
    public function eventName(): string;
}
