<?php

namespace App\Http\Controllers\Buyer;

use App\Exceptions\CreditException;
use App\Http\Controllers\Controller;
use App\Models\CreditApplication;
use App\Models\Order;
use App\Services\CreditWorkflow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CreditController extends Controller
{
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
            'slot' => ['required', Rule::in([...array_keys(CreditApplication::DOCUMENTS), 'transfer'])],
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
