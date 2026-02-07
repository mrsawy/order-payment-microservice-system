<?php

namespace App\Services\PaymentGateways;

class PayPalGateway implements PaymentGatewayInterface
{
    public function processPayment(float $amount, array $details): array
    {
        // Simulate PayPal API call
        sleep(1);

        // 95% success rate for demo
        $success = rand(1, 20) <= 19;

        if ($success) {
            return [
                'success' => true,
                'transaction_id' => 'PP-' . strtoupper(uniqid()),
                'message' => 'PayPal payment processed successfully',
                'gateway_response' => [
                    'paypal_email' => $details['paypal_email'] ?? 'user@example.com',
                    'processed_at' => now()->toDateTimeString(),
                ]
            ];
        }

        return [
            'success' => false,
            'transaction_id' => null,
            'message' => 'PayPal payment failed - account verification required',
            'gateway_response' => [
                'error_code' => 'ACCOUNT_VERIFICATION_REQUIRED',
                'processed_at' => now()->toDateTimeString(),
            ]
        ];
    }

    public function getName(): string
    {
        return 'paypal';
    }
}
