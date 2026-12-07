<?php

namespace App\Http\Controllers\Payment;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OcbcPaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class OcbcController extends Controller
{
    public function __construct(
        private OcbcPaymentService $paymentService,
    ) {}

    public function notify(Request $request)
    {
        Log::info('OCBC notify received', [
            'external_id' => (string) $request->header('X-EXTERNAL-ID'),
            'payload' => $request->all(),
            'headers' => $request->headers->all(),
            'method' => $request->method(),
            'path' => $request->fullUrl(),
        ]);
        Log::debug('OCBC notify raw body', [
            'raw' => $request->getContent(),
            'content_type' => (string) $request->header('Content-Type'),
        ]);

        $result = $this->paymentService->processNotification(
            $request->all(),
            [
                'x-signature' => (string) $request->header('X-SIGNATURE'),
                'x-timestamp' => (string) $request->header('X-TIMESTAMP'),
                'x-external-id' => (string) $request->header('X-EXTERNAL-ID'),
            ],
        );

        if (! $result['success']) {
            Log::warning('OCBC notification rejected', [
                'message' => $result['message'],
                'external_id' => $request->header('X-EXTERNAL-ID'),
            ]);

            return response()->json([
                'responseCode' => '401',
                'responseMessage' => $result['message'],
            ], 401);
        }

        return response()->json([
            'responseCode' => '2005200',
            'responseMessage' => 'Successful',
        ]);
    }

    public function qr(Order $order, Request $request)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        if ($order->status !== 'unpaid' || $order->payment_status !== 'pending'
            || ($order->isCredit() && ! $order->creditApplication?->usesInitialQr())) {
            return response()->json(['error' => 'Order tidak menunggu pembayaran.'], 422);
        }

        try {
            return response()->json($this->paymentService->generateQr($order));
        } catch (\Throwable $e) {
            Log::error('OCBC QR generation failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'error' => 'Gagal membuat QR pembayaran. Silakan coba lagi.',
            ], 502);
        }
    }

    public function status(Order $order, Request $request)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $expiresAt = data_get($order->payment, 'payload.expires_at');

        if (in_array($order->payment_status, ['paid', 'dp_paid'], true)) {
            return response()->json(['paid' => true, 'status' => 'paid', 'expires_at' => $expiresAt]);
        }

        try {
            return response()->json($this->paymentService->query($order) + [
                'expires_at' => $expiresAt,
            ]);
        } catch (\Throwable $e) {
            Log::error('OCBC payment status failed', [
                'order_id' => $order->id,
                'error' => $e->getMessage(),
                'exception' => $e,
            ]);

            return response()->json([
                'paid' => false,
                'status' => 'pending',
                'expires_at' => $expiresAt,
            ]);
        }
    }
}
