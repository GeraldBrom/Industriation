<?php

namespace App\Domain\Cart\Domain\Events;

use DateTimeImmutable;
use Ramsey\Uuid\Uuid;

abstract class AbstractDomainEvent implements DomainEvent
{
    private readonly DateTimeImmutable $occurredOn;
    private readonly string $eventId;

    public function __construct()
    {
        $this->occurredOn = new DateTimeImmutable();
        $this->eventId = Uuid::uuid4()->toString();
    }

    public function occurredOn(): DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function eventId(): string
    {
        return $this->eventId;
    }

    public function eventName(): string
    {
        return static::class;
    }
}
