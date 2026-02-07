<?php

namespace Shared\Events;

class OrderCreatedEvent
{
    public function __construct(
        public readonly int $orderId,
        public readonly int $userId,
        public readonly string $orderNumber,
        public readonly float $total,
        public readonly string $createdAt
    ) {}

    public function toArray(): array
    {
        return [
            'order_id' => $this->orderId,
            'user_id' => $this->userId,
            'order_number' => $this->orderNumber,
            'total' => $this->total,
            'created_at' => $this->createdAt,
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }
}
