<?php

namespace App\Services\PaymentGateways;

class StripeGateway implements PaymentGatewayInterface
{
    public function processPayment(float $amount, array $details): array
    {
        // Simulate Stripe API call
        sleep(1);

        // 92% success rate for demo
        $success = rand(1, 25) <= 23;

        if ($success) {
            return [
                'success' => true,
                'transaction_id' => 'STRIPE-' . strtoupper(uniqid()),
                'message' => 'Stripe payment processed successfully',
                'gateway_response' => [
                    'stripe_charge_id' => 'ch_' . uniqid(),
                    'processed_at' => now()->toDateTimeString(),
                ]
            ];
        }

        return [
            'success' => false,
            'transaction_id' => null,
            'message' => 'Stripe payment failed - card declined',
            'gateway_response' => [
                'error_code' => 'CARD_DECLINED',
                'processed_at' => now()->toDateTimeString(),
            ]
        ];
    }

    public function getName(): string
    {
        return 'stripe';
    }
}
