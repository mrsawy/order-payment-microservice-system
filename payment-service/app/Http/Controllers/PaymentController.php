<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\PaymentService;
use App\Services\PaymentGateways\PaymentGatewayFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    private PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    public function index(Request $request)
    {
        $query = Payment::query();

        if ($request->has('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->orderBy('created_at', 'desc')->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'payment_method' => 'required|in:' . implode(',', PaymentGatewayFactory::getAvailableGateways()),
            'amount' => 'required|numeric|min:0.01',
            'payment_details' => 'sometimes|array',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $payment = $this->paymentService->processPayment($request->all());

            return response()->json([
                'success' => true,
                'data' => $payment,
                'message' => $payment->status === 'successful'
                    ? 'Payment processed successfully'
                    : 'Payment failed'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        $payment = Payment::find($id);

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }

    public function checkOrderPayments($orderId)
    {
        $hasPayments = $this->paymentService->checkOrderHasPayments($orderId);

        return response()->json([
            'success' => true,
            'has_payments' => $hasPayments
        ]);
    }

    public function checkSuccessfulPayments($orderId)
    {
        $hasSuccessfulPayments = $this->paymentService->checkOrderHasSuccessfulPayments($orderId);

        return response()->json([
            'success' => true,
            'has_successful_payments' => $hasSuccessfulPayments
        ]);
    }

    public function availableGateways()
    {
        return response()->json([
            'success' => true,
            'gateways' => PaymentGatewayFactory::getAvailableGateways()
        ]);
    }
}
