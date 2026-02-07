<?php

namespace App\Services;

use App\Models\Payment;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PaymentService
{
    public function processPayment(array $data): Payment
    {
        // Step 1: Validate order exists and is confirmed
        $order = $this->validateOrder($data['order_id']);

        DB::beginTransaction();
        try {
            // Step 2: Create payment record
            $payment = Payment::create([
                'order_id' => $data['order_id'],
                'payment_method' => $data['payment_method'],
                'amount' => $data['amount'],
                'status' => 'pending',
            ]);

            // Step 3: Get the appropriate payment gateway
            $gateway = PaymentGatewayFactory::create($data['payment_method']);

            // Step 4: Process payment through gateway
            $result = $gateway->processPayment(
                $data['amount'],
                $data['payment_details'] ?? []
            );

            // Step 5: Update payment with result
            $payment->update([
                'status' => $result['success'] ? 'successful' : 'failed',
                'transaction_id' => $result['transaction_id'],
                'gateway_response' => json_encode($result['gateway_response']),
                'processed_at' => now(),
            ]);

            DB::commit();

            Log::info('Payment processed', [
                'payment_id' => $payment->payment_id,
                'status' => $payment->status
            ]);

            return $payment;
        } catch (Exception $e) {
            DB::rollBack();

            Log::error('Payment processing failed', [
                'error' => $e->getMessage()
            ]);

            throw new Exception('Payment processing failed: ' . $e->getMessage());
        }
    }

    private function validateOrder(int $orderId): array
    {
        try {
            // Call Order Service to get order details
            $response = Http::get("http://localhost:8002/api/orders/{$orderId}");

            if (!$response->successful()) {
                throw new Exception('Order not found');
            }

            $order = $response->json('data');

            // Check if order is confirmed
            if ($order['status'] !== 'confirmed') {
                throw new Exception('Payment can only be processed for confirmed orders');
            }

            return $order;
        } catch (Exception $e) {
            throw new Exception('Order validation failed: ' . $e->getMessage());
        }
    }

    public function checkOrderHasPayments(int $orderId): bool
    {
        return Payment::where('order_id', $orderId)->exists();
    }

    public function checkOrderHasSuccessfulPayments(int $orderId): bool
    {
        return Payment::where('order_id', $orderId)
            ->where('status', 'successful')
            ->exists();
    }
}
