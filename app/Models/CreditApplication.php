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
        'documents_submitted' => 'Dokumen Diajukan',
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
            'documents_submitted_at' => 'datetime',
            'simulation_published_at' => 'datetime',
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

    public function buyerPage(): string
    {
        return match ($this->stage) {
            'initial_dp' => 'pesanan',
            'simulation', 'simulation_review' => 'simulasi',
            'credit_documents', 'documents_submitted', 'leasing_survey' => 'dokumen',
            'dp_shortfall', 'shortfall_review' => 'kekurangan-dp',
            default => 'penyelesaian',
        };
    }

    public function buyerStatusMessage(): string
    {
        return match ($this->stage) {
            'initial_dp' => 'Silakan bayar DP awal melalui QRIS OCBC.',
            'simulation' => 'DP awal sudah kami terima. Mohon menunggu admin mengirimkan simulasi kredit.',
            'simulation_review' => 'Simulasi kredit sudah tersedia. Silakan periksa dan berikan persetujuan.',
            'credit_documents' => 'Silakan lengkapi dan unggah dokumen persyaratan kredit Anda.',
            'documents_submitted', 'leasing_survey' => 'Dokumen Anda telah diajukan ke pihak leasing. Mohon menunggu proses persetujuan.',
            'dp_shortfall' => 'Silakan lakukan pembayaran kekurangan DP untuk melanjutkan proses transaksi.',
            'shortfall_review' => 'Pembayaran kekurangan DP sedang menunggu verifikasi.',
            'credit_cancelled' => $this->refund_completed_at
                ? 'Pengembalian DP sudah dicatat.'
                : 'Pengembalian DP akan diproses oleh dealer.',
            'credit_complete' => $this->order?->status === 'completed'
                ? 'Transaksi dan penyerahan unit telah selesai.'
                : 'Pembayaran DP sudah terpenuhi. Mohon menunggu penyerahan unit motor.',
            default => 'Pembayaran DP sudah terpenuhi. Mohon menunggu proses penyelesaian dan penyerahan unit motor.',
        };
    }

    public function buyerStatusLabel(): string
    {
        return match ($this->stage) {
            'initial_dp' => 'Menunggu DP Awal',
            'simulation' => 'Menunggu Simulasi Kredit',
            'simulation_review' => 'Persetujuan Simulasi',
            'credit_documents' => 'Melengkapi Dokumen Kredit',
            'documents_submitted', 'leasing_survey' => 'Menunggu Persetujuan Leasing',
            'dp_shortfall' => 'Menunggu Pembayaran Kekurangan DP',
            'shortfall_review' => 'Menunggu Verifikasi DP',
            'credit_cancelled' => 'Pengembalian DP',
            default => 'Penyelesaian Transaksi',
        };
    }

    public function buyerWorkflowTimeline(): array
    {
        $shortfall = $this->relationLoaded('payments')
            ? $this->payments->firstWhere('type', 'dp_shortfall')
            : $this->shortfallPayment();
        $noShortfall = $this->survey_approved_at && $this->dp_shortfall_amount !== null
            && (float) $this->dp_shortfall_amount === 0.0;
        $steps = [
            ['label' => 'Menunggu DP Awal', 'time' => $this->initial_dp_at],
            ['label' => 'Menunggu Simulasi Kredit', 'time' => $this->simulation_revision
                ? ($this->simulation_published_at ?? $this->simulation_approved_at ?? $this->updated_at) : null],
            ['label' => 'Persetujuan Simulasi', 'time' => $this->simulation_approved_at],
            ['label' => 'Melengkapi dan Mengajukan Dokumen Kredit', 'time' => $this->documents_submitted_at ?? $this->documents_sent_at],
            ['label' => 'Menunggu Persetujuan Leasing', 'time' => $this->survey_approved_at],
            ['label' => $noShortfall ? 'Kekurangan DP Tidak Diperlukan' : 'Menunggu Pembayaran Kekurangan DP',
                'time' => $noShortfall ? $this->survey_approved_at : ($shortfall?->paid_at ?? $this->shortfall_paid_at)],
            ['label' => $noShortfall ? 'Verifikasi DP Tidak Diperlukan' : 'Menunggu Verifikasi Transfer DP',
                'time' => $noShortfall ? $this->survey_approved_at : $this->shortfall_paid_at],
            ['label' => 'Penyelesaian Transaksi / Penyerahan Unit Motor', 'time' => $this->order?->completed_at ?? $this->unit_pickup_at],
        ];
        $current = match ($this->stage) {
            'initial_dp' => 0,
            'simulation' => 1,
            'simulation_review' => 2,
            'credit_documents' => 3,
            'documents_submitted', 'leasing_survey' => 4,
            'dp_shortfall' => 5,
            'shortfall_review' => 6,
            default => 7,
        };

        return collect($steps)->map(fn (array $step, int $index) => $step + [
            'done' => (bool) $step['time'],
            'current' => ! $step['time'] && $index === $current && $this->status !== self::STATUS_REFUND,
        ])->all();
    }

    public function adminOrderTimeline(): array
    {
        $settledAt = $this->pelunasanPayment()?->paid_at ?? $this->payment_at;

        if (! $this->usesInitialQr()) {
            $dpAt = $this->dpPayment()?->paid_at;
            $steps = [
                'spk' => ['SPK', $this->spk_at],
                'survey' => ['Survei leasing', $this->survey_at],
                'survey_approved' => ['Persetujuan leasing', $this->survey_approved_at],
                'unit_preparation' => ['Persiapan unit', $this->unit_preparation_at],
                'dp' => ['Pembayaran DP', $dpAt],
                'leasing_settlement' => ['Pelunasan leasing', $settledAt],
                'unit_pickup' => ['Penyerahan unit', $this->unit_pickup_at],
            ];
            $current = $this->stage === 'payment' ? ($dpAt ? 'leasing_settlement' : 'dp') : $this->stage;
        } else {
            $current = $this->stage;
            $shortfall = $this->shortfallPayment();
            $noShortfall = $this->survey_approved_at && $this->dp_shortfall_amount !== null
                && (float) $this->dp_shortfall_amount <= 0;
            $steps = [
                'initial_dp' => ['Pembayaran DP awal', $this->initial_dp_at],
                'simulation' => ['Pengiriman simulasi kredit', $this->simulation_published_at],
                'simulation_review' => ['Persetujuan simulasi oleh customer', $this->simulation_approved_at],
                'credit_documents' => ['Pengajuan dokumen oleh customer', $this->documents_submitted_at ?? $this->documents_sent_at],
                'documents_submitted' => ['Pengiriman dokumen ke leasing', $this->documents_sent_at],
                'leasing_survey' => ['Persetujuan leasing', $this->survey_approved_at],
                'dp_shortfall' => ['Pembayaran kekurangan DP', $shortfall?->paid_at ?? $this->shortfall_paid_at, $noShortfall],
                'shortfall_review' => ['Verifikasi kekurangan DP', $this->shortfall_paid_at, $noShortfall],
                'leasing_invoice' => ['Penagihan ke leasing', $this->invoice_sent_at],
                'leasing_settlement' => ['Pelunasan leasing', $settledAt],
            ];
        }

        $timeline = [];
        foreach ($steps as $key => $step) {
            [$label, $time] = $step;
            $skipped = $step[2] ?? false;
            $timeline[] = [
                'label' => $label,
                'time' => $skipped ? null : $time,
                'skipped' => $skipped,
                'done' => ! $skipped && $time !== null,
                'current' => $key === $current && ! $time && ! $skipped && $this->status === self::STATUS_IN_PROGRESS,
            ];
        }

        return $timeline;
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
