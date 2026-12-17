<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pengajuan pembelian motor secara kredit (leasing).
 *
 * Timeline/tahapan mengikuti alur pembelian kredit dealer:
 * SPK → Survey → Persetujuan Survey → Persiapan Unit → Pembayaran → Pengambilan Unit.
 * `stage` selalu menyimpan tahapan yang SEDANG berjalan (timestamp tahapan
 * sebelumnya sudah terisi), sehingga dapat difilter/ditampilkan di admin.
 */
#[Fillable([
    'order_id',
    'application_no',
    'leasing_name',
    'po_number',
    'po_date',
    'dp_amount',
    'initial_dp_amount',
    'leasing_dp_amount',
    'dp_shortfall_amount',
    'leasing_settlement_amount',
    'credit_tenor',
    'monthly_installment',
    'simulation_approved_at',
    'documents',
    'stage',
    'status',
    'spk_at',
    'survey_at',
    'survey_approved_at',
    'unit_preparation_at',
    'payment_at',
    'unit_pickup_at',
    'notes',
])]
class CreditApplication extends Model
{
    use HasFactory;

    /** Urutan tahapan pembelian kredit (key = kolom timestamp '{key}_at'). */
    public const STAGES = [
        'spk' => 'SPK',
        'survey' => 'Survey',
        'survey_approved' => 'Persetujuan Survey',
        'unit_preparation' => 'Persiapan Unit',
        'payment' => 'Pembayaran',
        'unit_pickup' => 'Pengambilan Unit',
    ];

    public const STAGE_DESCRIPTIONS = [
        'spk' => 'Pembuatan dan penerbitan Surat Pemesanan Kendaraan',
        'survey' => 'Proses survey customer oleh pihak leasing',
        'survey_approved' => 'Hasil survey dan persetujuan pengajuan kredit',
        'unit_preparation' => 'Dealer mulai menyiapkan unit motor',
        'payment' => 'Proses pembayaran DP dan pelunasan',
        'unit_pickup' => 'Customer melakukan pengambilan motor',
    ];

    public const WORKFLOW_STAGES = [
        'initial_dp' => 'Pembayaran DP Awal',
        'simulation' => 'Menunggu Simulasi Kredit',
        'simulation_review' => 'Persetujuan Simulasi',
        'credit_documents' => 'Dokumen Kredit',
        'leasing_survey' => 'Survey dan Keputusan Leasing',
        'dp_shortfall' => 'Pembayaran Kekurangan DP',
        'shortfall_review' => 'Verifikasi Transfer DP',
        'leasing_invoice' => 'Penagihan ke Leasing',
        'leasing_settlement' => 'Pelunasan Leasing',
        'credit_complete' => 'Kredit Selesai',
        'credit_cancelled' => 'CANCEL DP KEMBALI',
    ];

    public const DOCUMENTS = [
        'ktp' => 'KTP pemohon',
        'kk' => 'Kartu Keluarga',
        'ktp_suami' => 'KTP suami (opsional)',
        'ktp_istri' => 'KTP istri (opsional)',
        'slip_gaji' => 'Slip gaji',
        'listrik' => 'Rekening listrik',
        'pbb' => 'Bukti PBB',
        'tabungan' => 'Rekening tabungan 3 bulan',
    ];

    public const STATUS_REFUND = 'cancel_dp_kembali';

    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'order_id', 'application_no', 'leasing_name', 'po_number', 'po_date',
        'dp_amount', 'initial_dp_amount', 'leasing_dp_amount', 'dp_shortfall_amount',
        'leasing_settlement_amount', 'credit_tenor', 'monthly_installment',
        'simulation_approved_at', 'documents', 'stage', 'status',
        'spk_at', 'survey_at', 'survey_approved_at', 'unit_preparation_at',
        'payment_at', 'unit_pickup_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'dp_amount' => 'decimal:2',
            'initial_dp_amount' => 'decimal:2',
            'leasing_dp_amount' => 'decimal:2',
            'dp_shortfall_amount' => 'decimal:2',
            'leasing_settlement_amount' => 'decimal:2',
            'documents' => 'array',
            'initial_dp_at' => 'datetime',
            'documents_sent_at' => 'datetime',
            'shortfall_paid_at' => 'datetime',
            'invoice_sent_at' => 'datetime',
            'refund_completed_at' => 'datetime',
            'simulation_approved_at' => 'datetime',
            'po_date' => 'date',
            'spk_at' => 'datetime',
            'survey_at' => 'datetime',
            'survey_approved_at' => 'datetime',
            'unit_preparation_at' => 'datetime',
            'payment_at' => 'datetime',
            'unit_pickup_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CreditPayment::class);
    }

    /** Kolom timestamp untuk sebuah tahapan. */
    public static function stageTimestampColumn(string $stage): string
    {
        return $stage.'_at';
    }

    public static function stageLabelStatic(string $stage): string
    {
        return self::STAGES[$stage] ?? self::WORKFLOW_STAGES[$stage] ?? $stage;
    }

    public function stageLabel(): string
    {
        return self::stageLabelStatic($this->stage);
    }

    public static function stageDescription(string $stage): string
    {
        return self::STAGE_DESCRIPTIONS[$stage] ?? '';
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_IN_PROGRESS => 'Diproses',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_REFUND => 'CANCEL DP KEMBALI',
            default => $this->status,
        };
    }

    public function statusBadge(): string
    {
        return match ($this->status) {
            self::STATUS_IN_PROGRESS => 'bg-yellow',
            self::STATUS_COMPLETED => 'bg-green',
            self::STATUS_REJECTED, self::STATUS_REFUND => 'bg-red',
            default => 'bg-gray',
        };
    }

    public function stageBadge(): string
    {
        return match ($this->stage) {
            'spk' => 'bg-gray',
            'survey' => 'bg-blue',
            'survey_approved' => 'bg-purple',
            'unit_preparation' => 'bg-orange',
            'payment' => 'bg-yellow',
            'unit_pickup' => 'bg-green',
            default => 'bg-gray',
        };
    }

    /**
     * Tahapan berikutnya yang harus diselesaikan (timestamp pertama yang kosong).
     * null = seluruh tahapan sudah selesai.
     */
    public function currentStage(): ?string
    {
        foreach (array_keys(self::STAGES) as $stage) {
            if (! $this->{self::stageTimestampColumn($stage)}) {
                return $stage;
            }
        }

        return null;
    }

    public function isStageDone(string $stage): bool
    {
        return (bool) $this->{self::stageTimestampColumn($stage)};
    }

    /** Data timeline untuk ditampilkan (buyer & admin). */
    public function timeline(): array
    {
        $current = $this->currentStage();

        return collect(self::STAGES)
            ->map(fn (string $label, string $key) => [
                'key' => $key,
                'label' => $label,
                'description' => self::STAGE_DESCRIPTIONS[$key] ?? '',
                'done' => $this->isStageDone($key),
                'current' => $key === $current && $this->status === self::STATUS_IN_PROGRESS,
                'time' => $this->{self::stageTimestampColumn($key)},
            ])
            ->values()
            ->all();
    }

    // Query-based agar selalu membaca data terbaru (tidak pakai cache relasi).
    public function dpPayment(): ?CreditPayment
    {
        return $this->payments()->where('type', CreditPayment::TYPE_DP)->first();
    }

    public function pelunasanPayment(): ?CreditPayment
    {
        return $this->payments()->where('type', CreditPayment::TYPE_PELUNASAN)->first();
    }

    public function totalPaid(): float
    {
        return (float) $this->payments()->whereNotNull('paid_at')->sum('amount');
    }

    public function sisaAmount(): float
    {
        return $this->status === self::STATUS_REFUND ? 0 : max(0, $this->orderValue() - $this->totalPaid());
    }

    public function usesInitialQr(): bool
    {
        return (float) $this->initial_dp_amount > 0 && array_key_exists($this->stage, self::WORKFLOW_STAGES);
    }

    public function orderValue(): float
    {
        $order = $this->order;

        if (! $order) {
            return 0;
        }

        return $this->usesInitialQr()
            ? Order::roundToNearestThousand((float) $order->subtotal + (float) $order->shipping_cost - (float) $order->discount_amount)
            : (float) $order?->total;
    }

    public function hasRequiredDocuments(): bool
    {
        $required = array_diff_key(self::DOCUMENTS, array_flip(['ktp_suami', 'ktp_istri']));

        return array_diff_key($required, array_filter($this->documents ?? [])) === [];
    }

    public function shortfallPayment(): ?CreditPayment
    {
        return $this->payments()->where('type', 'dp_shortfall')->first();
    }

    public function buyerWorkflowTimeline(): array
    {
        $steps = [
            'initial_dp' => ['label' => 'Menunggu DP awal', 'time' => $this->initial_dp_at],
            'simulation' => ['label' => 'Menunggu simulasi awal', 'time' => $this->initial_dp_at],
            'simulation_review' => ['label' => 'Menunggu persetujuan simulasi', 'time' => $this->simulation_approved_at],
            'credit_documents' => ['label' => 'Melengkapi dokumen kredit', 'time' => $this->documents_sent_at],
            'leasing_survey' => ['label' => 'Menunggu survey dan keputusan leasing', 'time' => $this->survey_at],
            'dp_shortfall' => ['label' => 'Menunggu pembayaran kekurangan DP', 'time' => $this->shortfall_paid_at],
            'shortfall_review' => ['label' => 'Menunggu verifikasi transfer DP', 'time' => $this->shortfall_paid_at],
            'leasing_invoice' => ['label' => 'Menunggu penagihan ke leasing', 'time' => $this->invoice_sent_at],
            'leasing_settlement' => ['label' => 'Menunggu pelunasan dari leasing', 'time' => $this->payment_at],
            'credit_complete' => ['label' => 'Pembayaran leasing diterima', 'time' => $this->payment_at],
        ];
        $keys = array_keys($steps);
        $currentIndex = array_search($this->stage, $keys, true);

        return collect($steps)->map(function (array $step, string $key) use ($keys, $currentIndex) {
            $index = array_search($key, $keys, true);
            $done = $currentIndex !== false && $index < $currentIndex;

            if ($key === 'initial_dp') {
                $done = (bool) $this->initial_dp_at;
            }
            if ($key === 'simulation') {
                $done = $this->simulation_revision > 0;
            }
            if ($key === 'simulation_review') {
                $done = (bool) $this->simulation_approved_at;
            }
            if ($key === 'credit_documents') {
                $done = (bool) $this->documents_sent_at;
            }
            if ($key === 'leasing_survey') {
                $done = (bool) $this->survey_approved_at;
            }
            if ($key === 'dp_shortfall' || $key === 'shortfall_review') {
                $done = (float) $this->dp_shortfall_amount <= 0 || (bool) $this->shortfall_paid_at;
            }
            if ($key === 'leasing_invoice') {
                $done = (bool) $this->invoice_sent_at;
            }
            if ($key === 'leasing_settlement' || $key === 'credit_complete') {
                $done = $this->status === self::STATUS_COMPLETED;
            }

            return [
                'label' => $step['label'],
                'done' => $done,
                'current' => $key === $this->stage,
                'time' => $step['time'],
            ];
        })->values()->all();
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
