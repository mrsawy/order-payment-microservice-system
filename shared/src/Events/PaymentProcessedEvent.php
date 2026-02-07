<?php

namespace Shared\Events;

class PaymentProcessedEvent
{
    public function __construct(
        public readonly int $paymentId,
        public readonly int $orderId,
        public readonly string $status,
        public readonly float $amount,
        public readonly string $processedAt
    ) {}

    public function toArray(): array
    {
        return [
            'payment_id' => $this->paymentId,
            'order_id' => $this->orderId,
            'status' => $this->status,
            'amount' => $this->amount,
            'processed_at' => $this->processedAt,
        ];
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }
}
