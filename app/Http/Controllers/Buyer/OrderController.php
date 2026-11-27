<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\CreditService;
use App\Services\OrderService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function __construct(
        private PaymentService $paymentService,
        private OrderService $orderService,
        private CreditService $creditService,
    ) {}

    public function index(Request $request)
    {
        Log::info('[ORDER] index', [
            'user_id' => $request->user()?->id,
            'user_email' => $request->user()?->email,
            'session_id' => $request->session()->getId(),
        ]);
        $status = $request->query('status', '');
        $search = trim((string) $request->query('search', ''));

        $orders = Order::query()
            ->where('user_id', $request->user()->id)
            ->when($status !== '' && in_array($status, Order::STATUSES), fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('order_no', 'like', '%'.$search.'%'))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('buyer.orders.index', compact('orders', 'status', 'search'));
    }

    public function show(Request $request, Order $order)
    {
        Log::info('[ORDER] show', [
            'order_id' => $order->id,
            'order_user_id' => $order->user_id,
            'auth_user_id' => $request->user()?->id,
            'auth_user_email' => $request->user()?->email,
            'match' => $order->user_id == $request->user()?->id,
            'session_id' => $request->session()->getId(),
        ]);

        if ($order->user_id != $request->user()->id) {
            abort(403);
        }

        $order->load(['items.part', 'items.variant.part', 'shipment', 'payment', 'creditApplication.payments']);

        $timeline = $this->buildTimeline($order);
        $creditTimeline = $order->creditApplication?->timeline();

        return view('buyer.orders.show', compact('order', 'timeline', 'creditTimeline'));
    }

    public function invoice(Request $request, Order $order)
    {
        if ($order->user_id != $request->user()->id) {
            abort(403);
        }

        $order->load(['items', 'shipment', 'payment', 'user']);

        return view('buyer.orders.invoice', compact('order'));
    }

    public function confirmReceived(Request $request, Order $order)
    {
        if ($order->user_id != $request->user()->id) {
            abort(403);
        }

        if ($order->status !== 'shipped') {
            return back()->withErrors(['confirm' => 'Pesanan tidak dalam status dikirim.']);
        }

        $this->orderService->markAsCompleted($order);

        // Pembelian kredit: penerimaan unit oleh customer menutup tahap terakhir.
        if ($order->creditApplication) {
            try {
                $this->creditService->confirmPickupIfReady(
                    $order->creditApplication,
                    'Unit diterima customer.'
                );
            } catch (\App\Exceptions\CreditException $e) {
                report($e);
            }
        }

        return redirect()->route('buyer.orders.show', $order)->with('status', 'Pesanan telah dikonfirmasi diterima.');
    }

    public function payRemaining(Request $request, Order $order)
    {
        if ($order->user_id != $request->user()->id) {
            abort(403);
        }

        if ((float) $order->remaining_amount <= 0) {
            return back()->withErrors(['payment' => 'Pesanan ini sudah lunas.']);
        }

        // Process full payment for the remaining amount
        DB::transaction(function () use ($order) {
            $totalCost = (float) $order->subtotal + (float) $order->shipping_cost - (float) ($order->discount_amount ?? 0);

            $this->orderService->markAsPaid($order, [
                'total' => $totalCost,
                'remaining_amount' => 0,
                'payment_status' => 'paid',
                'status' => 'paid',
                'indent_status' => $order->is_indent ? 'paid_full' : null,
            ]);

            // Update payment record
            if ($payment = $order->payment) {
                $payment->update([
                    'amount' => $totalCost,
                    'status' => 'success',
                    'paid_at' => now(),
                ]);
            }
        });

        return redirect()->route('buyer.orders.show', $order)->with('status', 'Pelunasan berhasil! Faktur Pembelian Sepeda Motor & Kwitansi Pelunasan kini dapat dicetak.');
    }

    private function buildTimeline(Order $order): array
    {
        $shippedLabel = $order->isDealerPickup() ? 'Siap Diambil' : 'Shipped';

        if ($order->isCashVehicle()) {
            $dpPaid = $order->isDpPaid() || $order->isFullyPaid() || in_array($order->status, ['paid', 'processing', 'shipped', 'completed'], true);
            $fullyPaid = $order->isFullyPaid();
            $processing = in_array($order->status, ['processing', 'shipped', 'completed'], true);
            $shipped = in_array($order->status, ['shipped', 'completed'], true);
            $completed = $order->status === 'completed';

            $tl = [
                ['label' => 'Order Dibuat', 'time' => $order->created_at, 'done' => true],
                ['label' => 'Pembayaran DP', 'time' => $order->created_at, 'done' => $dpPaid || $order->status !== 'unpaid'],
                ['label' => 'Pembayaran DP Berhasil', 'time' => $dpPaid ? ($order->paid_at ?? $order->updated_at) : null, 'done' => $dpPaid],
                ['label' => 'Pemesanan Diproses', 'time' => $processing ? $order->updated_at : null, 'done' => $processing],
                ['label' => 'Pembayaran Pelunasan', 'time' => $processing ? $order->updated_at : null, 'done' => $fullyPaid],
                ['label' => 'Pembayaran Pelunasan Berhasil', 'time' => $fullyPaid ? ($order->paid_at ?? $order->updated_at) : null, 'done' => $fullyPaid],
                ['label' => 'Siap Diambil / Shipped', 'time' => $order->shipped_at, 'done' => $shipped],
                ['label' => 'Complete', 'time' => $order->completed_at, 'done' => $completed],
            ];

            if ($order->status === 'cancelled') {
                $tl[] = ['label' => 'Cancelled', 'time' => $order->cancelled_at, 'done' => true];
            }

            return $tl;
        }

        $tl = [];
        $tl[] = ['label' => 'Order Created', 'time' => $order->created_at, 'done' => true];
        $tl[] = ['label' => 'Awaiting Payment', 'time' => $order->created_at, 'done' => $order->status !== 'unpaid' || $order->payment_status === 'paid'];
        $tl[] = ['label' => 'Payment Successful', 'time' => $order->paid_at, 'done' => in_array($order->status, ['paid','processing','shipped','completed'])];
        $tl[] = ['label' => 'Processing', 'time' => $order->status === 'processing' ? $order->updated_at : null, 'done' => in_array($order->status, ['processing','shipped','completed'])];
        $tl[] = ['label' => $shippedLabel, 'time' => $order->shipped_at, 'done' => in_array($order->status, ['shipped','completed'])];
        $tl[] = ['label' => 'Completed', 'time' => $order->completed_at, 'done' => $order->status === 'completed'];

        if ($order->status === 'cancelled') {
            $tl[] = ['label' => 'Cancelled', 'time' => $order->cancelled_at, 'done' => true];
        }

        return $tl;
    }
}
