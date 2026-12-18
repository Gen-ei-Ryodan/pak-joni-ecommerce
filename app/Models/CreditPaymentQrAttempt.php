<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditPaymentQrAttempt extends Model
{
    protected $fillable = [
        'credit_application_id', 'partner_reference', 'reference', 'external_id',
        'transaction_date', 'amount', 'qr_content', 'expires_at', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'expires_at' => 'datetime', 'paid_at' => 'datetime'];
    }

    public function creditApplication(): BelongsTo
    {
        return $this->belongsTo(CreditApplication::class);
    }
}
