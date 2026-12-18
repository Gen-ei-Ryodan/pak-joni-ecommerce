<?php

namespace App\Http\Controllers\Buyer;

use App\Exceptions\CreditException;
use App\Http\Controllers\Controller;
use App\Models\CreditApplication;
use App\Models\Order;
use App\Services\CreditShortfallPaymentService;
use App\Services\CreditWorkflow;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CreditController extends Controller
{
    public function page(Request $request, Order $order, string $page)
    {
        $credit = $this->ownedApplication($request, $order);
        abort_unless(in_array($page, ['pesanan', 'simulasi', 'dokumen', 'kekurangan-dp', 'penyelesaian'], true), 404);
        if ($page !== $credit->buyerPage()) {
            return redirect()->route('buyer.credit.page', ['order' => $order->order_no, 'page' => $credit->buyerPage()]);
        }
        $credit->load('payments');
        $order->load(['items', 'user']);

        return view('buyer.orders.credit-page', compact('order', 'credit', 'page'));
    }

    public function submit(Request $request, Order $order, CreditWorkflow $workflow)
    {
        $credit = $this->ownedApplication($request, $order);
        try {
            $workflow->submitDocuments($credit);
        } catch (CreditException $exception) {
            return back()->withErrors(['credit' => $exception->getMessage()]);
        }

        return redirect()->route('buyer.credit.page', ['order' => $order->order_no, 'page' => 'dokumen'])
            ->with('status', 'Dokumen Anda telah diajukan ke pihak leasing. Mohon menunggu proses persetujuan.');
    }

    public function shortfallQr(Request $request, Order $order, CreditShortfallPaymentService $payments)
    {
        $credit = $this->ownedApplication($request, $order);
        try {
            return response()->json($payments->generate($credit));
        } catch (CreditException $exception) {
            return response()->json(['error' => $exception->getMessage()], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['error' => 'QRIS belum dapat dibuat. Silakan coba lagi.'], 502);
        }
    }

    public function shortfallStatus(Request $request, Order $order, CreditShortfallPaymentService $payments)
    {
        $credit = $this->ownedApplication($request, $order);
        try {
            return response()->json($payments->status($credit));
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json(['error' => 'Status pembayaran belum dapat diperiksa.'], 502);
        }
    }

    public function shortfallReceipt(Request $request, Order $order)
    {
        $credit = $this->ownedApplication($request, $order);
        $payment = $credit->shortfallPayment();
        abort_unless($credit->shortfall_paid_at && $payment?->paid_at, 403);
        $order->load(['items', 'user']);
        $receipt = array_merge($order->receiptData('dp'), [
            'receipt_no' => $order->order_no.'/KW-DP-TAMBAHAN/'.$payment->paid_at->year,
            'receipt_date' => $payment->paid_at->toDateString(),
            'amount' => (float) $payment->amount,
            'amount_words' => terbilang((float) $payment->amount),
            'payment_for' => 'Pembayaran Kekurangan Uang Muka (DP)',
        ]);

        return Pdf::loadView('pdf.receipt', compact('order', 'receipt'))->setPaper('a4', 'landscape')
            ->download('kwitansi-kekurangan-dp-'.$order->order_no.'.pdf');
    }

    public function decide(Request $request, Order $order, CreditWorkflow $workflow)
    {
        $credit = $this->ownedApplication($request, $order);
        $data = $request->validate([
            'revision' => ['required', 'integer', 'min:1'],
            'decision' => ['required', Rule::in(['approve', 'cancel'])],
        ]);

        try {
            $workflow->decide($credit, (int) $data['revision'], $data['decision'] === 'approve');
        } catch (CreditException $exception) {
            return back()->withErrors(['credit' => $exception->getMessage()]);
        }

        return back()->with('status', $data['decision'] === 'approve' ? 'Simulasi disetujui.' : 'CANCEL DP KEMBALI');
    }

    public function preview(Request $request, Order $order, string $slot)
    {
        $credit = $this->ownedApplication($request, $order);
        abort_unless(isset(CreditApplication::DOCUMENTS[$slot]), 404);
        $path = $credit->documents[$slot] ?? null;
        $disk = Storage::disk('local');
        abort_unless($path && $disk->exists($path), 404);

        return $disk->response($path, $slot.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function upload(Request $request, Order $order, CreditWorkflow $workflow)
    {
        $credit = $this->ownedApplication($request, $order);
        $data = $request->validate([
            'slot' => ['required', Rule::in(array_keys(CreditApplication::DOCUMENTS))],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'extensions:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        try {
            $workflow->upload($credit, $data['slot'], $data['document']);
        } catch (CreditException $exception) {
            return back()->withErrors(['credit' => $exception->getMessage()]);
        }

        return back()->with('status', 'File berhasil diunggah.');
    }

    private function ownedApplication(Request $request, Order $order): CreditApplication
    {
        abort_unless((int) $order->user_id === (int) $request->user()->id, 403);

        $credit = $order->creditApplication;
        abort_unless($credit?->usesInitialQr(), 404);

        return $credit;
    }
}
