<?php

namespace App\Services\PaymentGateways;

class CreditCardGateway implements PaymentGatewayInterface
{
    public function processPayment(float $amount, array $details): array
    {
        // Simulate payment processing
        sleep(1); // Simulate API call delay

        // 90% success rate for demo
        $success = rand(1, 10) <= 9;

        if ($success) {
            return [
                'success' => true,
                'transaction_id' => 'CC-' . strtoupper(uniqid()),
                'message' => 'Credit card payment processed successfully',
                'gateway_response' => [
                    'card_last_four' => $details['card_last_four'] ?? '****',
                    'processed_at' => now()->toDateTimeString(),
                ]
            ];
        }

        return [
            'success' => false,
            'transaction_id' => null,
            'message' => 'Credit card payment failed - insufficient funds',
            'gateway_response' => [
                'error_code' => 'INSUFFICIENT_FUNDS',
                'processed_at' => now()->toDateTimeString(),
            ]
        ];
    }

    public function getName(): string
    {
        return 'credit_card';
    }
}
