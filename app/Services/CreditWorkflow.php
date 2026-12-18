<?php

namespace App\Services;

use App\Exceptions\CreditException;
use App\Models\CreditApplication;
use App\Models\CreditPaymentQrAttempt;
use App\Models\Order;
use App\Models\StockMutation;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class CreditWorkflow
{
    public function __construct(private OrderService $orders, private StockService $stock) {}

    public function recordInitialDp(Order $order, ?string $reference): void
    {
        $this->locked($order->creditApplication, function (CreditApplication $app, Order $order) use ($reference) {
            if ($app->initial_dp_at) {
                return;
            }

            if (! $this->orders->markAsPaid($order, [
                'payment_status' => 'dp_paid',
                'payment_provider' => 'ocbc',
                'payment_reference' => $reference,
            ])) {
                throw new CreditException('DP awal tidak dapat dicatat untuk status pesanan ini.');
            }

            $order->update([
                'spk_no' => $order->spk_no ?: $order->order_no.'/SPK-JMC/'.now()->year,
                'spk_date' => $order->spk_date ?: now()->toDateString(),
                'receipt_no' => $order->receipt_no ?: $order->order_no.'/KW-DP/'.now()->year,
                'receipt_date' => $order->receipt_date ?: now()->toDateString(),
            ]);
            $this->payment($app, 'dp', (float) $app->initial_dp_amount, [
                'method' => 'qris', 'reference' => $reference, 'paid_at' => now(),
            ]);
            $app->forceFill(['initial_dp_at' => now(), 'spk_at' => now(), 'stage' => 'simulation'])->save();
        });
    }

    public function publishSimulation(CreditApplication $app, array $data): void
    {
        $this->locked($app, function (CreditApplication $app) use ($data) {
            $this->expect($app, 'simulation', 'simulation_review');
            $dp = (float) ($data['simulation_dp'] ?? $app->initial_dp_amount);
            $principal = $app->orderValue() - $dp;
            if ($principal <= 0) {
                throw new CreditException('DP simulasi harus lebih kecil dari total harga pesanan.');
            }
            $months = (int) $data['credit_tenor'];
            $interest = $principal * ((float) $data['annual_rate'] / 100) * ($months / 12);
            $monthly = round(($principal + $interest + (float) $data['additional_fees']) / $months);
            $app->forceFill([
                'leasing_name' => $data['leasing_name'],
                'simulation_dp' => $dp,
                'credit_tenor' => $months,
                'annual_rate' => $data['annual_rate'],
                'additional_fees' => $data['additional_fees'],
                'monthly_installment' => $monthly,
                'simulation_revision' => $app->simulation_revision + 1,
                'simulation_published_at' => now(),
                'stage' => 'simulation_review',
            ])->save();
        });
    }

    public function decide(CreditApplication $app, int $revision, bool $accept): void
    {
        $this->locked($app, function (CreditApplication $app, Order $order) use ($revision, $accept) {
            $this->expect($app, 'simulation_review');
            if ($revision !== (int) $app->simulation_revision) {
                throw new CreditException('Simulasi sudah diperbarui. Periksa simulasi terbaru.');
            }
            if ($accept) {
                $app->update(['simulation_approved_at' => now(), 'stage' => 'credit_documents']);

                return;
            }
            $this->cancelForRefund($app, $order);
        });
    }

    public function upload(CreditApplication $app, string $slot, UploadedFile $file): void
    {
        $this->locked($app, function (CreditApplication $app) use ($slot, $file) {
            if ($slot === 'transfer') {
                $this->expect($app, 'dp_shortfall');
                $path = $this->store($app, $file);
                $this->payment($app, 'dp_shortfall', (float) $app->dp_shortfall_amount, ['proof_path' => $path]);
                $app->update(['stage' => 'shortfall_review']);

                return;
            }

            $this->expect($app, 'credit_documents');
            $documents = $app->documents ?? [];
            $oldPath = $documents[$slot] ?? null;
            $documents[$slot] = $this->store($app, $file);
            $app->update(['documents' => $documents]);
            $this->deleteAfterCommit($oldPath);
        });
    }

    public function sendDocuments(CreditApplication $app): void
    {
        $this->locked($app, function (CreditApplication $app) {
            $this->expect($app, 'documents_submitted');
            if (! $app->hasRequiredDocuments()) {
                throw new CreditException('Dokumen customer belum lengkap.');
            }
            $app->forceFill(['documents_sent_at' => now(), 'stage' => 'leasing_survey'])->save();
        });
    }

    public function submitDocuments(CreditApplication $app): void
    {
        $this->locked($app, function (CreditApplication $app) {
            $this->expect($app, 'credit_documents');
            if (! $app->hasRequiredDocuments()) {
                throw new CreditException('Dokumen customer belum lengkap.');
            }
            $app->forceFill(['documents_submitted_at' => now(), 'stage' => 'documents_submitted'])->save();
        });
    }

    public function confirmShortfall(CreditPaymentQrAttempt $attempt): void
    {
        $this->locked($attempt->creditApplication, function (CreditApplication $app, Order $order) use ($attempt) {
            $attempt = CreditPaymentQrAttempt::query()->lockForUpdate()->findOrFail($attempt->id);
            if ($attempt->paid_at) {
                return;
            }
            if ((float) $attempt->amount !== (float) $app->dp_shortfall_amount) {
                throw new CreditException('Nominal kekurangan DP tidak sesuai.');
            }
            if ($app->shortfall_paid_at) {
                $attempt->update(['paid_at' => now()]);
                \Illuminate\Support\Facades\Log::warning('Duplicate credit shortfall payment received', [
                    'credit_application_id' => $app->id, 'attempt_id' => $attempt->id,
                ]);
                return;
            }
            $this->expect($app, 'dp_shortfall');
            $this->payment($app, 'dp_shortfall', (float) $attempt->amount, [
                'method' => 'qris', 'reference' => $attempt->reference, 'paid_at' => now(),
            ]);
            $attempt->update(['paid_at' => now()]);
            $order->update(['remaining_amount' => $app->leasing_settlement_amount]);
            $app->forceFill(['shortfall_paid_at' => now(), 'stage' => 'leasing_invoice'])->save();
        });
    }

    public function approveLeasing(CreditApplication $app, array $data): void
    {
        $this->locked($app, function (CreditApplication $app) use ($data) {
            $this->expect($app, 'leasing_survey');
            $dp = round((float) $data['leasing_dp_amount'], 2);
            $total = $app->orderValue();
            if ($dp < (float) $app->initial_dp_amount || $dp >= $total) {
                throw new CreditException('DP leasing harus minimal sebesar DP awal dan lebih kecil dari total pesanan.');
            }
            $shortfall = round($dp - (float) $app->initial_dp_amount, 2);
            $app->forceFill([
                'po_number' => $data['po_number'],
                'po_date' => $data['po_date'],
                'survey_at' => now(),
                'survey_approved_at' => now(),
                'leasing_dp_amount' => $dp,
                'dp_shortfall_amount' => $shortfall,
                'leasing_settlement_amount' => round($total - $dp, 2),
                'shortfall_paid_at' => $shortfall > 0 ? null : now(),
                'stage' => $shortfall > 0 ? 'dp_shortfall' : 'leasing_invoice',
            ])->save();
        });
    }

    public function reviewShortfall(CreditApplication $app, bool $accept, int $actor): void
    {
        $this->locked($app, function (CreditApplication $app, Order $order) use ($accept, $actor) {
            $this->expect($app, 'shortfall_review');
            $payment = $app->shortfallPayment();
            if (! $accept) {
                $payment->delete();
                $app->update(['stage' => 'dp_shortfall']);
                $this->deleteAfterCommit($payment->proof_path);

                return;
            }
            $payment->update(['paid_at' => now(), 'recorded_by' => $actor]);
            $order->update(['remaining_amount' => $app->leasing_settlement_amount]);
            $app->forceFill(['shortfall_paid_at' => now(), 'stage' => 'leasing_invoice'])->save();
        });
    }

    public function sendInvoice(CreditApplication $app): void
    {
        $this->locked($app, function (CreditApplication $app) {
            $this->expect($app, 'leasing_invoice');
            $app->forceFill(['invoice_sent_at' => now(), 'stage' => 'leasing_settlement'])->save();
        });
    }

    public function settle(CreditApplication $app, string $reference, int $actor): void
    {
        $this->locked($app, function (CreditApplication $app, Order $order) use ($reference, $actor) {
            $this->expect($app, 'leasing_settlement');
            $this->payment($app, 'pelunasan', (float) $app->leasing_settlement_amount, [
                'paid_at' => now(), 'reference' => $reference, 'recorded_by' => $actor,
            ]);
            $order->update(['payment_status' => 'paid', 'remaining_amount' => 0]);
            $app->update(['stage' => 'credit_complete', 'status' => CreditApplication::STATUS_COMPLETED, 'payment_at' => now()]);
        });
    }

    public function rejectLeasing(CreditApplication $app, string $notes): void
    {
        $this->locked($app, function (CreditApplication $app, Order $order) use ($notes) {
            $this->expect($app, 'leasing_survey');
            $app->update(['survey_at' => now(), 'notes' => $notes]);
            $this->cancelForRefund($app, $order);
        });
    }

    public function confirmRefund(CreditApplication $app, string $reference): void
    {
        $this->locked($app, function (CreditApplication $app, Order $order) use ($reference) {
            if ($app->status !== CreditApplication::STATUS_REFUND || $app->refund_completed_at) {
                throw new CreditException('Tidak ada pengembalian DP yang menunggu pencatatan.');
            }

            $app->forceFill(['refund_completed_at' => now(), 'refund_reference' => $reference])->save();
        });
    }

    private function cancelForRefund(CreditApplication $app, Order $order): void
    {
        if ($order->status !== 'paid') {
            throw new CreditException('Pesanan tidak dapat dibatalkan pada tahap ini.');
        }

        $order->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $app->update(['status' => CreditApplication::STATUS_REFUND, 'stage' => 'credit_cancelled']);

        foreach (StockMutation::where('reference_type', Order::class)->where('reference_id', $order->id)->where('type', 'order')->get() as $mutation) {
            if ($mutation->quantity < 0 && $mutation->stockable) {
                $this->stock->adjustStock($mutation->stockable, -$mutation->quantity, 'restock', 'Pembatalan kredit', Order::class, $order->id);
            }
        }
    }

    private function store(CreditApplication $app, UploadedFile $file): string
    {
        $path = $file->store('credit/'.$app->id, 'local');
        if (! $path) {
            throw new CreditException('File gagal disimpan. Silakan coba lagi.');
        }

        return $path;
    }

    private function deleteAfterCommit(?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => Storage::disk('local')->delete($path));
        }
    }

    private function payment(CreditApplication $app, string $type, float $amount, array $extra): void
    {
        $payment = $app->payments()->make([
            'type' => $type,
            'payer_type' => $type === 'pelunasan' ? 'leasing' : 'customer',
            'amount' => $amount,
            'method' => 'transfer',
        ]);
        $payment->forceFill($extra)->save();
    }

    private function locked(CreditApplication $app, Closure $action): void
    {
        DB::transaction(function () use ($app, $action) {
            $order = Order::query()->lockForUpdate()->findOrFail($app->order_id);
            $record = CreditApplication::query()->lockForUpdate()->findOrFail($app->id);
            if (! $record->usesInitialQr()) {
                throw new CreditException('Pengajuan menggunakan alur kredit sebelumnya.');
            }
            $record->setRelation('order', $order);
            $action($record, $order);
        });
    }

    private function expect(CreditApplication $app, string ...$stages): void
    {
        if ($app->status !== CreditApplication::STATUS_IN_PROGRESS || ! in_array($app->stage, $stages, true)) {
            throw new CreditException('Tahap pengajuan telah berubah. Muat ulang halaman.');
        }
    }
}
