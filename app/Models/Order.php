<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

#[Fillable([
    'user_id',
    'order_no',
    'status',
    'is_admin_verified',
    'admin_verified_at',
    'admin_verified_by',
    'payment_status',
    'payment_method',
    'purchase_type',
    'needs_tax_invoice',
    'ktp_image_path',
    'transfer_proof_path',
    'transfer_proof_at',
    'transfer_verified_at',
    'transfer_verified_by',
    'buyer_phone',
    'payment_provider',
    'payment_reference',
    'paid_at',
    'subtotal',
    'shipping_cost',
    'shipping_type',
    'total',
    'dp_amount',
    'remaining_amount',
    'is_indent',
    'indent_status',
    'address_snapshot',
    'shipping_snapshot',
    'shipping_courier',
    'shipping_receipt',
    'shipped_at',
    'completed_at',
    'cancelled_at',
    'invoice_no',
    'invoice_date',
    'receipt_no',
    'receipt_date',
    'receipt_payment_for',
    'spk_no',
    'spk_date',
    'spk_order_date',
    'stnk_name',
    'stnk_address',
    'motor_color',
    'manufacturing_year',
    'spk_payment_type',
    'leasing_provider',
    'spk_dp_amount',
    'credit_tenor',
    'monthly_installment',
    'booking_fee',
    'spk_checklist_docs',
    'spk_notes',
    'chassis_no',
    'engine_no',
    'buyer_nik',
    'buyer_name',
    'buyer_address',
    'notes',
    'signatory_name',
])]
class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'order_no', 'status', 'is_admin_verified', 'admin_verified_at', 'admin_verified_by',
        'payment_status', 'payment_method', 'purchase_type', 'needs_tax_invoice', 'ktp_image_path',
        'transfer_proof_path', 'transfer_proof_at', 'transfer_verified_at', 'transfer_verified_by',
        'buyer_phone', 'payment_provider', 'payment_reference', 'paid_at',
        'subtotal', 'shipping_cost', 'shipping_type', 'total',
        'dp_amount', 'remaining_amount', 'is_indent', 'indent_status',
        'address_snapshot', 'shipping_snapshot', 'shipping_courier', 'shipping_receipt',
        'shipped_at', 'completed_at', 'cancelled_at',
        'invoice_no', 'invoice_date', 'receipt_no', 'receipt_date', 'receipt_payment_for',
        'spk_no', 'spk_date', 'spk_order_date', 'stnk_name', 'stnk_address', 'motor_color', 'manufacturing_year',
        'spk_payment_type', 'leasing_provider', 'spk_dp_amount', 'credit_tenor',
        'monthly_installment', 'booking_fee', 'spk_checklist_docs', 'spk_notes',
        'chassis_no', 'engine_no', 'buyer_nik',
        'buyer_name', 'buyer_address', 'notes', 'signatory_name',
    ];

    public const STATUSES = ['unpaid', 'paid', 'processing', 'shipped', 'completed', 'cancelled'];

    public const SHIPPING_TYPE_COURIER = 'courier';

    public const SHIPPING_TYPE_DEALER_PICKUP = 'dealer_pickup';

    public const PAYMENT_STATUSES = ['pending', 'paid', 'failed', 'expired'];

    public const INDENT_STATUSES = ['waiting_stock', 'ready_for_delivery', 'waiting_payment', 'paid_full'];
    public const PURCHASE_TYPE_CASH = 'cash';
    public const PURCHASE_TYPE_CREDIT = 'credit';

    public const DEFAULT_MOTOR_INVOICE_NOTES = "Harga pada Dokumen ini mengacu pada harga Jual (On The Road),\nHarga sudah termasuk PPN 11%\nDokumen ini bukan merupakan tanda terima Uang,\nPembayaran dianggap SAH apabila Keseluruhan Uang telah diterima di Rekening Resmi atas nama CV. Jowimar Mandiri Makmur.";

    protected function casts(): array
    {
        return [
            'is_admin_verified' => 'boolean',
            'transfer_proof_at' => 'datetime',
            'transfer_verified_at' => 'datetime',
            'transfer_verified_by' => 'integer',
            'admin_verified_at' => 'datetime',
            'admin_verified_by' => 'integer',
            'subtotal' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'total' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'is_indent' => 'boolean',
            'address_snapshot' => 'array',
            'shipping_snapshot' => 'array',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'invoice_date' => 'date',
            'receipt_date' => 'date',
            'spk_date' => 'date',
            'spk_order_date' => 'date',
            'spk_dp_amount' => 'decimal:2',
            'monthly_installment' => 'decimal:2',
            'booking_fee' => 'decimal:2',
            'spk_checklist_docs' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function adminVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_verified_by');
    }

    public function transferVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'transfer_verified_by');
    }

    public function vehicleItems()
    {
        return $this->items->filter(fn (OrderItem $item) => $item->isVehicle());
    }

    public function partItems()
    {
        return $this->items->filter(fn (OrderItem $item) => $item->isPart());
    }

    public function hasVehicle(): bool
    {
        return $this->vehicleItems()->isNotEmpty();
    }

    public function hasParts(): bool
    {
        return $this->partItems()->isNotEmpty();
    }

    public function isDocumentsVerified(): bool
    {
        return (bool) $this->is_admin_verified;
    }

    public static function roundToNearestThousand(float|int $amount): int
    {
        return (int) (round($amount / 1000, 0, PHP_ROUND_HALF_UP) * 1000);
    }

    public static function generateMotorInvoiceNumber(): string
    {
        $year = now()->format('Y');
        $pattern = "%/FPSM-T/{$year}";

        $lastInvoice = self::where('invoice_no', 'like', $pattern)
            ->orderByRaw('CAST(SUBSTRING_INDEX(invoice_no, "/", 1) AS UNSIGNED) DESC')
            ->value('invoice_no');

        $seq = 1;
        if ($lastInvoice && preg_match('/^(\d+)\/FPSM-T\/' . $year . '$/', $lastInvoice, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return sprintf('%03d/FPSM-T/%s', $seq, $year);
    }

    public static function generateSpkNumber(): string
    {
        $year = now()->format('Y');
        $pattern = "%/SPK-JMC/{$year}";

        $lastSpk = self::where('spk_no', 'like', $pattern)
            ->orderByRaw('CAST(SUBSTRING_INDEX(spk_no, "/", 1) AS UNSIGNED) DESC')
            ->value('spk_no');

        $seq = 1;
        if ($lastSpk && preg_match('/^(\d+)\/SPK-JMC\/' . $year . '$/', $lastSpk, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return sprintf('%03d/SPK-JMC/%s', $seq, $year);
    }

    public static function generateReceiptNumber(string $type = 'lns'): string
    {
        $year = now()->format('Y');
        $prefix = strtoupper($type) === 'DP' ? 'KW-DP' : 'KW-LNS';
        $pattern = "%/{$prefix}/{$year}";

        $lastReceipt = self::where('receipt_no', 'like', $pattern)
            ->orderByRaw('CAST(SUBSTRING_INDEX(receipt_no, "/", 1) AS UNSIGNED) DESC')
            ->value('receipt_no');

        $seq = 1;
        if ($lastReceipt && preg_match('/^(\d+)\/' . $prefix . '\/' . $year . '$/', $lastReceipt, $m)) {
            $seq = (int) $m[1] + 1;
        }

        return sprintf('%03d/%s/%s', $seq, $prefix, $year);
    }

    /**
     * SPK (Surat Pemesanan Motor) data: stored values merged with sensible defaults
     */
    public function spkData(): array
    {
        $item = $this->vehicleItems()->first() ?? $this->items->first();
        $snapshot = $this->address_snapshot ?? [];

        $buyerName = $this->buyer_name ?: ($snapshot['recipient_name'] ?? $this->user?->name ?? '-');
        $buyerPhone = $this->buyer_phone ?: ($snapshot['phone'] ?? $this->user?->phone ?? '-');
        $buyerAddress = $this->buyer_address ?: collect([
            $snapshot['address_line1'] ?? '',
            $snapshot['address_line2'] ?? '',
            $snapshot['city'] ?? '',
            $snapshot['province'] ?? '',
            $snapshot['postal_code'] ?? '',
        ])->filter()->implode(', ');

        $modelName = $item ? ($item->name.($item->variant_name ? ' '.$item->variant_name : '')) : 'Sepeda Motor';
        $subtotal = $item ? (float) $item->line_total : (float) $this->total;
        $discount = (float) ($this->discount_amount ?? 0);
        $afterDiscount = max(0, $subtotal - $discount);

        return [
            'spk_no' => $this->spk_no ?: self::generateSpkNumber(),
            'spk_date' => $this->spk_date ? Carbon::parse($this->spk_date)->toDateString() : ($this->created_at ? Carbon::parse($this->created_at)->toDateString() : now()->toDateString()),
            'spk_order_date' => $this->spk_order_date ? Carbon::parse($this->spk_order_date)->toDateString() : ($this->spk_date ? Carbon::parse($this->spk_date)->toDateString() : ($this->created_at ? Carbon::parse($this->created_at)->toDateString() : now()->toDateString())),
            'buyer_name' => $buyerName,
            'buyer_phone' => $buyerPhone,
            'stnk_name' => $this->stnk_name ?: $buyerName,
            'stnk_address' => $this->stnk_address ?: $buyerAddress,
            'buyer_nik' => $this->buyer_nik ?: ($this->user?->ktp_no ?: '-'),
            'motor_model' => $modelName,
            'motor_color' => $this->motor_color ?: ($item?->variant_name ?: '-'),
            'manufacturing_year' => $this->manufacturing_year ?: date('Y'),
            'otr_price' => $subtotal,
            'discount' => $discount,
            'price_after_discount' => $afterDiscount,
            'payment_type' => $this->spk_payment_type ?: 'cash',
            'leasing_provider' => $this->leasing_provider,
            'dp_amount' => $this->spk_dp_amount !== null ? (float) $this->spk_dp_amount : (float) ($this->dp_amount ?? 0),
            'credit_tenor' => $this->credit_tenor,
            'monthly_installment' => $this->monthly_installment !== null ? (float) $this->monthly_installment : null,
            'booking_fee' => $this->booking_fee !== null ? (float) $this->booking_fee : 500000,
            // Order tunai: default kosong (tidak dicentang). Order kredit: berkas fisik disiapkan untuk leasing.
            'checklist_docs' => is_array($this->spk_checklist_docs)
                ? $this->spk_checklist_docs
                : ($this->isCredit() && ! $this->creditApplication?->usesInitialQr() ? ['ktp_suami', 'kartu_keluarga', 'slip_gaji', 'rekening_listrik', 'bukti_pbb'] : []),
            'spk_notes' => $this->spk_notes ?: '',
            'seller_name' => $this->signatory_name ?: 'Syati',
        ];
    }

    /**
     * Receipt data: stored values merged with defaults
     */
    public function isCashVehicle(): bool
    {
        return $this->hasVehicle() && ! $this->isCredit();
    }

    public function isDpPaid(): bool
    {
        return $this->dp_amount > 0 && ($this->payment_status === 'dp_paid' || ($this->paid_at !== null && (float) $this->remaining_amount > 0));
    }

    public function isFullyPaid(): bool
    {
        return ($this->payment_status === 'paid' && (float) $this->remaining_amount <= 0)
            || ($this->paid_at !== null && (float) $this->remaining_amount <= 0 && ! in_array($this->payment_status, ['unpaid', 'pending'], true));
    }

    /** Harga penuh order, termasuk pesanan kendaraan yang total pembayarannya dimulai dari DP. */
    public function payableOrderTotal(): float
    {
        if ($this->hasVehicle() && (float) $this->dp_amount > 0) {
            return (float) self::roundToNearestThousand(
                (float) $this->subtotal + (float) $this->shipping_cost - (float) $this->discount_amount
            );
        }

        return (float) $this->total;
    }

    /** Bukti transfer pelunasan sudah diunggah customer. */
    public function hasTransferProof(): bool
    {
        return ! empty($this->transfer_proof_path);
    }

    /** Menunggu verifikasi admin atas bukti transfer pelunasan. */
    public function isAwaitingTransferVerification(): bool
    {
        return $this->hasTransferProof() && $this->transfer_verified_at === null;
    }

    /** Pelunasan sudah diverifikasi admin (lunas). */
    public function isPelunasanVerified(): bool
    {
        return $this->transfer_verified_at !== null;
    }

    public function receiptData(?string $type = 'auto'): array
    {
        $item = $this->vehicleItems()->first() ?? $this->items->first();
        $itemName = $item ? ($item->name.($item->variant_name ? ' '.$item->variant_name : '')) : 'Unit Sepeda Motor';

        $snapshot = $this->address_snapshot ?? [];
        $buyerName = $this->buyer_name ?: ($snapshot['recipient_name'] ?? $this->user?->name);

        $isDp = $type === 'dp' || ($type === 'auto' && $this->isCashVehicle() && $this->dp_amount > 0 && (float) $this->remaining_amount > 0);

        if ($isDp) {
            $amount = (float) ($this->dp_amount ?: 500000);
            $receiptNo = ($this->receipt_no && str_contains($this->receipt_no, 'KW-DP'))
                ? $this->receipt_no
                : self::generateReceiptNumber('dp');
            $paymentFor = 'Pembayaran Uang Muka (DP) / Tanda Jadi ' . $itemName;
        } else {
            if ($this->creditApplication?->usesInitialQr()) {
                $amount = (float) $this->creditApplication->leasing_settlement_amount;
                $paymentFor = 'Pelunasan oleh leasing untuk '.$itemName;
                $buyerName = $this->creditApplication->leasing_name;
            } elseif ($this->isCashVehicle() && $this->dp_amount > 0) {
                $orderValue = self::roundToNearestThousand(
                    (float) $this->subtotal + (float) $this->shipping_cost - (float) $this->discount_amount
                );
                $amount = (float) ($this->remaining_amount > 0
                    ? $this->remaining_amount
                    : max(0, $orderValue - (float) $this->dp_amount));
                $paymentFor = 'Pelunasan Pembelian ' . $itemName;
            } else {
                $amount = (float) $this->total;
                $paymentFor = $this->receipt_payment_for ?: ('Pelunasan ' . $itemName);
            }
            $receiptNo = ($this->receipt_no && str_contains($this->receipt_no, 'KW-LNS'))
                ? $this->receipt_no
                : ($this->creditApplication?->usesInitialQr()
                    ? $this->order_no.'/KW-LNS/'.($this->creditApplication->payment_at?->year ?? now()->year)
                    : self::generateReceiptNumber('lns'));
        }

        $settlementDate = ! $isDp && $this->creditApplication?->usesInitialQr()
            ? $this->creditApplication->payment_at?->toDateString()
            : null;

        return [
            'receipt_no' => $receiptNo,
            'receipt_date' => $settlementDate ?? ($this->receipt_date ? Carbon::parse($this->receipt_date)->toDateString() : ($this->paid_at ? Carbon::parse($this->paid_at)->toDateString() : now()->toDateString())),
            'received_from' => $buyerName,
            'amount' => $amount,
            'amount_words' => terbilang($amount),
            'payment_for' => $paymentFor,
            'chassis_no' => $this->chassis_no,
            'engine_no' => $this->engine_no,
            'signatory_name' => $this->signatory_name ?: 'JONI',
        ];
    }

    /**
     * Motor invoice data: stored values merged with sensible defaults
     * (auto-fill from the order) for every field not yet filled in.
     */
    public function motorInvoiceData(): array
    {
        $snapshot = $this->address_snapshot ?? [];

        $data = [
            'invoice_no' => $this->invoice_no ?: self::generateMotorInvoiceNumber(),
            'invoice_date' => now()->toDateString(),
            'chassis_no' => null,
            'engine_no' => null,
            'buyer_nik' => null,
            'buyer_name' => $snapshot['recipient_name'] ?? $this->user?->name,
            'buyer_address' => collect([
                $snapshot['address_line1'] ?? '',
                $snapshot['address_line2'] ?? '',
                $snapshot['city'] ?? '',
                $snapshot['province'] ?? '',
                $snapshot['postal_code'] ?? '',
            ])->filter()->implode(', ') ?: null,
            'notes' => self::DEFAULT_MOTOR_INVOICE_NOTES,
            'signatory_name' => 'JONI',
        ];

        foreach ($this->only(array_keys($data)) as $key => $value) {
            if ($value !== null && $value !== '') {
                $data[$key] = $value;
            }
        }

        $data['invoice_date'] = Carbon::parse($data['invoice_date'])->toDateString();

        return $data;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function itemsSummary(): string
    {
        if (! $this->relationLoaded("items")) {
            $this->load("items");
        }

        if ($this->items->isEmpty()) {
            return "-";
        }

        return $this->items->map(function ($item) {
            $variant = $item->variant_name ? " (" . $item->variant_name . ")" : "";
            return $item->name . $variant . " x " . $item->quantity;
        })->implode(", ");
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    public function creditApplication(): HasOne
    {
        return $this->hasOne(CreditApplication::class);
    }

    /** Pembelian secara kredit (leasing): DP dari customer, pelunasan dari leasing. */
    public function isCredit(): bool
    {
        return $this->purchase_type === self::PURCHASE_TYPE_CREDIT;
    }

    public function purchaseTypeLabel(): string
    {
        return match ($this->purchase_type) {
            self::PURCHASE_TYPE_CREDIT => 'Kredit',
            default => 'Tunai',
        };
    }

    public function isDealerPickup(): bool
    {
        return $this->shipping_type === self::SHIPPING_TYPE_DEALER_PICKUP;
    }

    public function shippingTypeLabel(): string
    {
        return match ($this->shipping_type) {
            self::SHIPPING_TYPE_DEALER_PICKUP => 'Ambil di Dealer',
            default => 'Dikirim via Kurir',
        };
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            'unpaid' => 'bg-yellow',
            'paid' => 'bg-blue',
            'processing' => 'bg-purple',
            'shipped' => 'bg-orange',
            'completed' => 'bg-green',
            'cancelled' => 'bg-red',
            default => 'bg-gray',
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum Dibayar',
            'paid' => 'Dibayar',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function indentStatusLabel(): string
    {
        return static::indentStatusLabelStatic($this->indent_status);
    }

    public static function indentStatusLabelStatic(?string $status): string
    {
        return match ($status) {
            'waiting_stock' => 'Menunggu Stok',
            'ready_for_delivery' => 'Siap Dikirim',
            'waiting_payment' => 'Menunggu Pelunasan',
            'paid_full' => 'Lunas',
            default => '-',
        };
    }

    public function indentStatusBadge(): string
    {
        return match ($this->indent_status) {
            'waiting_stock' => 'bg-yellow',
            'ready_for_delivery' => 'bg-blue',
            'waiting_payment' => 'bg-orange',
            'paid_full' => 'bg-green',
            default => 'bg-gray',
        };
    }

    public function paymentStatusBadge(): string
    {
        return match ($this->payment_status) {
            'pending' => 'bg-yellow',
            'dp_paid' => 'bg-blue',
            'paid' => 'bg-green',
            'failed' => 'bg-red',
            'expired' => 'bg-gray',
            default => 'bg-gray',
        };
    }

    /**
     * Calculate payment expiry time (24 hours from creation).
     */
    public function paymentExpiresAt(): Carbon
    {
        return $this->created_at->addHours(24);
    }

    /**
     * Check if payment window has expired.
     */
    public function isPaymentExpired(): bool
    {
        return now()->greaterThan($this->paymentExpiresAt());
    }

    /**
     * Get remaining payment time in seconds.
     */
    public function paymentRemainingSeconds(): int
    {
        return max(0, now()->diffInSeconds($this->paymentExpiresAt(), false));
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        if (in_array($targetStatus, ['processing', 'shipped', 'cancelled'], true) && $this->isCredit()) {
            $app = $this->creditApplication;
            if ($app?->usesInitialQr() && ($targetStatus === 'cancelled' || ! $app->shortfall_paid_at)) {
                return false;
            }
        }

        $transitions = [
            'unpaid' => ['paid', 'cancelled'],
            'paid' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        return in_array($targetStatus, $transitions[$this->status] ?? []);
    }
}
