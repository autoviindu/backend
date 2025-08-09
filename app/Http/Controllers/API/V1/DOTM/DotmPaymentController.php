<?php

namespace App\Http\Controllers\API\V1\DOTM;

use App\Http\Controllers\Controller;
use App\Models\DOTM\DotmServiceRequest;
use App\Models\DOTM\DotmPayment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class DotmPaymentController extends Controller
{
    /**
     * Initiate payment for a service request.
     */
    public function initiatePayment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'request_id' => 'required|exists:dotm_service_requests,id',
            'payment_method' => 'required|in:esewa,khalti,ime_pay,bank_transfer',
            'payment_type' => 'required|in:service_fee,government_fee,expedite_fee,additional_fee',
            'amount' => 'required|numeric|min:1',
            'return_url' => 'nullable|url',
            'express_delivery' => 'boolean',
            'delivery_address' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::where('id', $request->request_id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

            // Create payment record
            $payment = DotmPayment::create([
                'request_id' => $serviceRequest->id,
                'payment_type' => $request->payment_type,
                'amount' => $request->amount,
                'currency' => 'NPR',
                'payment_method' => $request->payment_method,
                'status' => 'pending',
            ]);

            // Generate payment reference
            $paymentReference = 'DOTM-' . $serviceRequest->request_number . '-' . $payment->id;
            $payment->update(['payment_reference' => $paymentReference]);

            // Handle delivery request if provided
            if ($request->express_delivery && $request->delivery_address) {
                $this->createDeliveryRequest($serviceRequest, $request->delivery_address, true);
            }

            // Initialize payment with gateway
            $paymentData = $this->initializePaymentGateway($payment, $request);

            return response()->json([
                'success' => true,
                'message' => 'Payment initiated successfully.',
                'data' => [
                    'payment_id' => $payment->id,
                    'payment_reference' => $paymentReference,
                    'amount' => $payment->amount,
                    'formatted_amount' => $payment->formatted_amount,
                    'payment_method' => $payment->payment_method,
                    'gateway_data' => $paymentData,
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to initiate payment.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Handle payment callback from gateway.
     */
    public function handlePaymentCallback(Request $request): JsonResponse
    {
        $paymentMethod = $request->get('payment_method');
        $paymentReference = $request->get('oid') ?: $request->get('pidx') ?: $request->get('reference');

        try {
            $payment = DotmPayment::where('payment_reference', $paymentReference)->firstOrFail();

            switch ($paymentMethod) {
                case 'esewa':
                    return $this->handleEsewaCallback($request, $payment);
                case 'khalti':
                    return $this->handleKhaltiCallback($request, $payment);
                case 'ime_pay':
                    return $this->handleImePayCallback($request, $payment);
                default:
                    throw new \Exception('Unsupported payment method');
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment verification failed.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 400);
        }
    }

    /**
     * Get payment status.
     */
    public function getPaymentStatus(int $paymentId): JsonResponse
    {
        try {
            $payment = DotmPayment::whereHas('request', function ($query) {
                $query->where('user_id', auth()->id());
            })->findOrFail($paymentId);

            return response()->json([
                'success' => true,
                'data' => [
                    'payment_id' => $payment->id,
                    'payment_reference' => $payment->payment_reference,
                    'amount' => $payment->amount,
                    'formatted_amount' => $payment->formatted_amount,
                    'payment_method' => $payment->payment_method_display,
                    'status' => $payment->status,
                    'status_display' => $payment->status_display,
                    'paid_at' => $payment->paid_at?->format('M j, Y g:i A'),
                    'created_at' => $payment->created_at->format('M j, Y g:i A'),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Payment not found.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 404);
        }
    }

    /**
     * Request document pickup.
     */
    public function requestDocumentPickup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'request_id' => 'required|exists:dotm_service_requests,id',
            'pickup_address' => 'required|string|max:500',
            'pickup_date' => 'required|date|after:today',
            'pickup_time_slot' => 'required|in:morning,afternoon,evening',
            'contact_person' => 'required|string|max:100',
            'contact_phone' => 'required|string|max:20',
            'special_instructions' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::where('id', $request->request_id)
                ->where('user_id', auth()->id())
                ->firstOrFail();

            // Create delivery request
            $deliveryId = $this->createDeliveryRequest($serviceRequest, $request->pickup_address, false, [
                'pickup_date' => $request->pickup_date,
                'pickup_time_slot' => $request->pickup_time_slot,
                'contact_person' => $request->contact_person,
                'contact_phone' => $request->contact_phone,
                'special_instructions' => $request->special_instructions,
                'service_type' => 'document_pickup',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Document pickup requested successfully.',
                'data' => [
                    'delivery_id' => $deliveryId,
                    'pickup_date' => $request->pickup_date,
                    'pickup_time_slot' => $request->pickup_time_slot,
                    'estimated_cost' => $this->calculateDeliveryFee($request->pickup_address, 'pickup'),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to request document pickup.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Request document delivery.
     */
    public function requestDocumentDelivery(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'request_id' => 'required|exists:dotm_service_requests,id',
            'delivery_address' => 'required|string|max:500',
            'delivery_date' => 'required|date|after:today',
            'delivery_time_slot' => 'required|in:morning,afternoon,evening',
            'contact_person' => 'required|string|max:100',
            'contact_phone' => 'required|string|max:20',
            'express_delivery' => 'boolean',
            'special_instructions' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed.',
                'errors' => $validator->errors(),
            ], 422);
        }

        try {
            $serviceRequest = DotmServiceRequest::where('id', $request->request_id)
                ->where('user_id', auth()->id())
                ->whereIn('status', ['completed', 'in_progress']) // Only allow delivery for processed requests
                ->firstOrFail();

            // Create delivery request
            $deliveryId = $this->createDeliveryRequest($serviceRequest, $request->delivery_address, $request->express_delivery ?? false, [
                'delivery_date' => $request->delivery_date,
                'delivery_time_slot' => $request->delivery_time_slot,
                'contact_person' => $request->contact_person,
                'contact_phone' => $request->contact_phone,
                'special_instructions' => $request->special_instructions,
                'service_type' => 'document_delivery',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Document delivery requested successfully.',
                'data' => [
                    'delivery_id' => $deliveryId,
                    'delivery_date' => $request->delivery_date,
                    'delivery_time_slot' => $request->delivery_time_slot,
                    'express_delivery' => $request->express_delivery ?? false,
                    'estimated_cost' => $this->calculateDeliveryFee($request->delivery_address, 'delivery', $request->express_delivery ?? false),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to request document delivery.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Initialize payment gateway.
     */
    private function initializePaymentGateway(DotmPayment $payment, Request $request): array
    {
        switch ($payment->payment_method) {
            case 'esewa':
                return $this->initializeEsewa($payment, $request);
            case 'khalti':
                return $this->initializeKhalti($payment, $request);
            case 'ime_pay':
                return $this->initializeImePay($payment, $request);
            default:
                return ['message' => 'Payment method configuration pending'];
        }
    }

    /**
     * Initialize eSewa payment.
     */
    private function initializeEsewa(DotmPayment $payment, Request $request): array
    {
        // eSewa configuration
        $merchantCode = config('services.esewa.merchant_code');
        $secretKey = config('services.esewa.secret_key');
        $serviceUrl = config('services.esewa.service_url');

        $data = [
            'amt' => $payment->amount,
            'pcd' => $merchantCode,
            'psc' => 0,
            'txAmt' => 0,
            'scd' => 'EPAYTEST', // Use actual service code in production
            'pid' => $payment->payment_reference,
            'su' => $request->get('return_url', route('dotm.payment.success')),
            'fu' => $request->get('return_url', route('dotm.payment.failure')),
        ];

        return [
            'gateway' => 'esewa',
            'action_url' => $serviceUrl,
            'form_data' => $data,
        ];
    }

    /**
     * Initialize Khalti payment.
     */
    private function initializeKhalti(DotmPayment $payment, Request $request): array
    {
        $publicKey = config('services.khalti.public_key');
        
        return [
            'gateway' => 'khalti',
            'public_key' => $publicKey,
            'amount' => $payment->amount * 100, // Khalti expects paisa
            'product_identity' => $payment->payment_reference,
            'product_name' => "DOTM Service - {$payment->request->service->name}",
        ];
    }

    /**
     * Initialize IME Pay payment.
     */
    private function initializeImePay(DotmPayment $payment, Request $request): array
    {
        // IME Pay implementation would go here
        return [
            'gateway' => 'ime_pay',
            'message' => 'IME Pay integration coming soon',
        ];
    }

    /**
     * Handle eSewa payment callback.
     */
    private function handleEsewaCallback(Request $request, DotmPayment $payment): JsonResponse
    {
        $amt = $request->get('amt');
        $rid = $request->get('rid');
        $pid = $request->get('pid');
        
        // Verify payment with eSewa
        $verificationUrl = config('services.esewa.verification_url');
        $response = Http::get($verificationUrl, [
            'amt' => $amt,
            'rid' => $rid,
            'pid' => $pid,
            'scd' => config('services.esewa.merchant_code'),
        ]);

        if ($response->successful() && str_contains($response->body(), 'Success')) {
            $payment->update([
                'status' => 'completed',
                'paid_at' => now(),
                'payment_gateway_response' => $request->all(),
            ]);

            // Update service request payment status
            $this->updateRequestPaymentStatus($payment->request);

            return response()->json([
                'success' => true,
                'message' => 'Payment verified successfully.',
            ]);
        }

        $payment->update([
            'status' => 'failed',
            'payment_gateway_response' => $request->all(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Payment verification failed.',
        ], 400);
    }

    /**
     * Handle Khalti payment callback.
     */
    private function handleKhaltiCallback(Request $request, DotmPayment $payment): JsonResponse
    {
        $token = $request->get('token');
        $amount = $request->get('amount');
        
        // Verify payment with Khalti
        $secretKey = config('services.khalti.secret_key');
        $response = Http::withHeaders([
            'Authorization' => 'Key ' . $secretKey,
        ])->post('https://khalti.com/api/v2/payment/verify/', [
            'token' => $token,
            'amount' => $amount,
        ]);

        if ($response->successful()) {
            $responseData = $response->json();
            
            if ($responseData['state']['name'] === 'Completed') {
                $payment->update([
                    'status' => 'completed',
                    'paid_at' => now(),
                    'payment_gateway_response' => $responseData,
                ]);

                // Update service request payment status
                $this->updateRequestPaymentStatus($payment->request);

                return response()->json([
                    'success' => true,
                    'message' => 'Payment verified successfully.',
                ]);
            }
        }

        $payment->update([
            'status' => 'failed',
            'payment_gateway_response' => $response->json(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Payment verification failed.',
        ], 400);
    }

    /**
     * Handle IME Pay payment callback.
     */
    private function handleImePayCallback(Request $request, DotmPayment $payment): JsonResponse
    {
        // IME Pay callback implementation would go here
        return response()->json([
            'success' => false,
            'message' => 'IME Pay integration coming soon.',
        ], 501);
    }

    /**
     * Update service request payment status.
     */
    private function updateRequestPaymentStatus(DotmServiceRequest $serviceRequest): void
    {
        $totalPaid = $serviceRequest->payments()->where('status', 'completed')->sum('amount');
        $estimatedCost = $serviceRequest->estimated_cost;

        if ($totalPaid >= $estimatedCost) {
            $serviceRequest->update(['payment_status' => 'paid']);
        } elseif ($totalPaid > 0) {
            $serviceRequest->update(['payment_status' => 'partial']);
        }
    }

    /**
     * Create delivery/pickup request.
     */
    private function createDeliveryRequest(DotmServiceRequest $serviceRequest, string $address, bool $express = false, array $additionalData = []): string
    {
        // This would integrate with a delivery service or internal logistics system
        $deliveryId = 'DEL-' . $serviceRequest->request_number . '-' . Str::random(6);
        
        // Store delivery request in service_data
        $currentServiceData = $serviceRequest->service_data ?? [];
        $currentServiceData['delivery_requests'][] = array_merge([
            'delivery_id' => $deliveryId,
            'address' => $address,
            'express' => $express,
            'status' => 'requested',
            'created_at' => now()->toISOString(),
        ], $additionalData);
        
        $serviceRequest->update(['service_data' => $currentServiceData]);
        
        return $deliveryId;
    }

    /**
     * Calculate delivery fee based on address and service type.
     */
    private function calculateDeliveryFee(string $address, string $serviceType, bool $express = false): float
    {
        $baseFee = 500; // Base delivery fee in NPR
        
        // Adjust fee based on location (simplified logic)
        if (str_contains(strtolower($address), 'kathmandu')) {
            $locationFee = 0;
        } elseif (str_contains(strtolower($address), 'bhaktapur') || str_contains(strtolower($address), 'lalitpur')) {
            $locationFee = 200;
        } else {
            $locationFee = 1000; // Outside valley
        }
        
        // Express delivery surcharge
        $expressFee = $express ? 500 : 0;
        
        return $baseFee + $locationFee + $expressFee;
    }
}