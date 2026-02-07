<?php

namespace App\Services\PaymentGateways;

use Exception;

class PaymentGatewayFactory
{
    private static array $gateways = [
        'credit_card' => CreditCardGateway::class,
        'paypal' => PayPalGateway::class,
        'stripe' => StripeGateway::class,
    ];

    public static function create(string $gatewayName): PaymentGatewayInterface
    {
        if (!isset(self::$gateways[$gatewayName])) {
            throw new Exception("Payment gateway '{$gatewayName}' not found");
        }

        $gatewayClass = self::$gateways[$gatewayName];

        return new $gatewayClass();
    }

    public static function getAvailableGateways(): array
    {
        return array_keys(self::$gateways);
    }

    // This method makes it easy to add new gateways
    public static function register(string $name, string $gatewayClass): void
    {
        self::$gateways[$name] = $gatewayClass;
    }
}
