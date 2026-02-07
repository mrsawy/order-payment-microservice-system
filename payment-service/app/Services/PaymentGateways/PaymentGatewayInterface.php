<?php

namespace App\Services\PaymentGateways;

interface PaymentGatewayInterface
{
    public function processPayment(float $amount, array $details): array;
    public function getName(): string;
}
