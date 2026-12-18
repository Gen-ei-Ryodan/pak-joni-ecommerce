<?php

namespace App\Services;

use App\Exceptions\CreditException;
use App\Models\CreditApplication;
use App\Models\CreditPaymentQrAttempt;
use Illuminate\Support\Facades\DB;

class CreditShortfallPaymentService
{
    public function __construct(
        private OcbcPaymentService $ocbc,
        private CreditWorkflow $workflow,
    ) {}

    public function generate(CreditApplication $application): array
    {
        $previous = $this->latest($application);
        if ($previous && ! $previous->paid_at && $previous->expires_at->isPast()) {
            $this->verify($previous);
        }

        return DB::transaction(function () use ($application) {
            $app = CreditApplication::query()->lockForUpdate()->findOrFail($application->id);
            if ($app->shortfall_paid_at) {
                return ['paid' => true];
            }
            if ($app->stage !== 'dp_shortfall' || $app->status !== CreditApplication::STATUS_IN_PROGRESS
                || (float) $app->dp_shortfall_amount <= 0) {
                throw new CreditException('Pembayaran kekurangan DP belum tersedia.');
            }

            $attempt = $this->latest($app);
            if (! $attempt || $attempt->expires_at->isPast()) {
                $partner = str_pad((string) $app->id, 10, '0', STR_PAD_LEFT).random_int(1000000000, 9999999999);
                $qr = $this->ocbc->merchantQr([
                    'op' => 'generate', 'partner' => $partner, 'amount' => (float) $app->dp_shortfall_amount,
                ]);
                $attempt = CreditPaymentQrAttempt::create([
                    'credit_application_id' => $app->id,
                    'partner_reference' => $partner,
                    'reference' => $qr['reference'],
                    'external_id' => $qr['external'],
                    'transaction_date' => $qr['date'],
                    'amount' => $app->dp_shortfall_amount,
                    'qr_content' => $qr['qr'],
                    'expires_at' => now()->addMinutes(OcbcPaymentService::QR_VALIDITY_MINUTES),
                ]);
            }

            return ['paid' => false, 'qr_content' => $attempt->qr_content, 'expires_at' => $attempt->expires_at->toIso8601String()];
        });
    }

    public function status(CreditApplication $app): array
    {
        if ($app->shortfall_paid_at) {
            return ['paid' => true];
        }
        $attempt = $this->latest($app);

        return ['paid' => $attempt ? $this->verify($attempt) : false];
    }

    public function notification(array $references, ?float $amount, string $currency, string $status): ?bool
    {
        $attempt = CreditPaymentQrAttempt::query()
            ->whereIn('reference', $references)->orWhereIn('partner_reference', $references)->first();
        if (! $attempt) {
            return null;
        }
        if ($currency !== 'IDR' || $amount === null || abs($amount - (float) $attempt->amount) > 0.001) {
            return false;
        }

        return $status === '00' ? $this->verify($attempt) : true;
    }

    private function latest(CreditApplication $app): ?CreditPaymentQrAttempt
    {
        return CreditPaymentQrAttempt::where('credit_application_id', $app->id)->latest('id')->first();
    }

    private function verify(CreditPaymentQrAttempt $attempt): bool
    {
        if ($attempt->paid_at) {
            return true;
        }
        $result = $this->ocbc->merchantQr([
            'op' => 'query', 'reference' => $attempt->reference, 'external' => $attempt->external_id,
            'date' => $attempt->transaction_date, 'amount' => (float) $attempt->amount,
        ]);
        if ($result['paid']) {
            $this->workflow->confirmShortfall($attempt);
        }

        return $result['paid'];
    }
}
