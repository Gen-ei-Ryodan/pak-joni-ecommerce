<?php

namespace App\Filament\Resources\CreditApplicationResource\Pages;

use App\Exceptions\CreditException;
use App\Filament\Resources\CreditApplicationResource;
use App\Filament\Resources\OrderResource;
use App\Models\CreditApplication;
use App\Models\CreditPayment;
use App\Services\CreditService;
use App\Services\CreditWorkflow;
use Illuminate\Support\Facades\Storage;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

/**
 * Detail pengajuan kredit + aksi tahapan timeline.
 *
 * Aksi tersedia mengikuti urutan tahapan dan hanya muncul saat tahapan
 * terkait memang sedang berjalan (tidak dapat melompat tahapan).
 */
class ViewCreditApplication extends ViewRecord
{
    protected static string $resource = CreditApplicationResource::class;

    protected function getHeaderActions(): array
    {
        if (! $this->record->order) {
            return [];
        }

        if ($this->record->usesInitialQr()) {
            return [
                Actions\Action::make('open_order')
                    ->label('Lihat Order Terkait')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (): string => OrderResource::getUrl('view', ['record' => $this->record->order]))
                    ->openUrlInNewTab(),
            ];
        }

        return [
            Actions\Action::make('open_order')
                ->label('Buka Pesanan')
                ->icon('heroicon-o-shopping-bag')
                ->color('gray')
                ->url(fn (): string => OrderResource::getUrl('view', ['record' => $this->record->order]))
                ->openUrlInNewTab(),

            $this->issueSpkAction(),
            $this->recordSurveyAction(),
            $this->approveSurveyAction(),
            $this->rejectSurveyAction(),
            $this->recordPoAction(),
            $this->prepareUnitAction(),
            $this->recordDpPaymentAction(),
            $this->recordPelunasanPaymentAction(),
            $this->confirmPickupAction(),
        ];
    }

    public function progressActions(string $progress): array
    {
        if (! $this->record->order || ! $this->record->usesInitialQr()) {
            return [];
        }

        $names = match ($progress) {
            'simulation' => ['publish_simulation'],
            'credit_documents' => ['send_documents'],
            'leasing_survey' => ['approve_leasing', 'reject_leasing'],
            'dp_shortfall' => ['verify_shortfall', 'reject_shortfall'],
            'leasing_invoice' => ['send_invoice'],
            'leasing_settlement' => ['settle_leasing'],
            'credit_cancelled' => ['refund_credit'],
            default => [],
        };

        return $names ? array_filter($this->workflowActions(),
            fn (Actions\Action $action) => in_array($action->getName(), $names, true)) : [];
    }

    private function workflowActions(): array
    {
        $workflow = app(CreditWorkflow::class);

        return [
            $this->workflowAction('publish_simulation', 'Kirim Simulasi', ['simulation', 'simulation_review'],
                fn (array $data) => $workflow->publishSimulation($this->record, $data))
                ->schema([
                    TextInput::make('leasing_name')->label('Nama leasing')->required()->maxLength(255)
                        ->default(fn () => $this->record->leasing_name),
                    TextInput::make('simulation_dp')->label('DP untuk simulasi (Rp)')->numeric()->minValue(0)
                        ->maxValue(fn () => $this->record->orderValue() - 1)
                        ->placeholder(fn () => number_format((float) $this->record->initial_dp_amount, 0, ',', '.'))
                        ->helperText('Kosongkan untuk memakai DP awal dari pesanan.'),
                    TextInput::make('credit_tenor')->label('Tenor (bulan)')->integer()->minValue(1)->maxValue(120)->required()
                        ->default(fn () => $this->record->credit_tenor),
                    TextInput::make('annual_rate')->label('Bunga flat per tahun (%)')->numeric()->minValue(0)->maxValue(100)->required()
                        ->default(fn () => $this->record->annual_rate),
                    TextInput::make('additional_fees')->label('Biaya tambahan (Rp)')->numeric()->minValue(0)
                        ->maxValue(999999999999)->required()->default(fn () => $this->record->additional_fees),
                ]),
            $this->workflowAction('send_documents', 'Catat Dokumen Dikirim', ['documents_submitted'],
                fn () => $workflow->sendDocuments($this->record))
                ->requiresConfirmation()
                ->modalDescription('Konfirmasi setelah dokumen lengkap dikirim ke pihak leasing.'),
            $this->workflowAction('approve_leasing', 'Catat Persetujuan Leasing', ['leasing_survey'],
                fn (array $data) => $workflow->approveLeasing($this->record, $data))
                ->schema([
                    TextInput::make('po_number')->label('Nomor PO')->required()->maxLength(255),
                    DatePicker::make('po_date')->label('Tanggal PO')->required(),
                    TextInput::make('leasing_dp_amount')->label('DP dari leasing (Rp)')->numeric()->required()
                        ->minValue(fn () => (float) $this->record->initial_dp_amount)
                        ->maxValue(fn () => $this->record->orderValue() - 1),
                ]),
            $this->workflowAction('reject_leasing', 'Catat Penolakan Leasing', ['leasing_survey'],
                fn (array $data) => $workflow->rejectLeasing($this->record, $data['notes']))
                ->schema([Textarea::make('notes')->label('Alasan penolakan')->required()->maxLength(1000)])
                ->color('danger'),
            $this->workflowAction('verify_shortfall', 'Verifikasi Kekurangan DP', ['shortfall_review'],
                fn () => $workflow->reviewShortfall($this->record, true, auth()->id()))
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Pastikan transfer Rp '.number_format((float) $this->record->dp_shortfall_amount, 0, ',', '.').' sudah diterima.'),
            $this->workflowAction('reject_shortfall', 'Minta Unggah Ulang Bukti', ['shortfall_review'],
                fn () => $workflow->reviewShortfall($this->record, false, auth()->id()))->requiresConfirmation()->color('warning'),
            $this->workflowAction('send_invoice', 'Catat Tagihan Dikirim', ['leasing_invoice'],
                fn () => $workflow->sendInvoice($this->record))
                ->requiresConfirmation()
                ->modalDescription(fn () => 'Konfirmasi tagihan Rp '.number_format((float) $this->record->leasing_settlement_amount, 0, ',', '.').' sudah dikirim ke leasing.'),
            $this->workflowAction('settle_leasing', 'Catat Pelunasan Leasing', ['leasing_settlement'],
                fn (array $data) => $workflow->settle($this->record, $data['reference'], auth()->id()))
                ->schema([TextInput::make('reference')->label('Referensi transfer leasing')->required()->maxLength(255)
                    ->helperText(fn () => 'Catat setelah Rp '.number_format((float) $this->record->leasing_settlement_amount, 0, ',', '.').' diterima.')]),
            $this->workflowAction('refund_credit', 'Catat Refund Manual', ['credit_cancelled'],
                fn (array $data) => $workflow->confirmRefund($this->record, $data['reference']))
                ->schema([TextInput::make('reference')->label('Referensi pengembalian DP')->required()->maxLength(255)
                    ->helperText(fn () => 'Catat setelah Rp '.number_format((float) $this->record->initial_dp_amount, 0, ',', '.').' dikembalikan.')]),
        ];
    }

    private function workflowAction(string $name, string $label, array $stages, callable $action): Actions\Action
    {
        return Actions\Action::make($name)
            ->label($label)
            ->visible(fn () => CreditApplicationResource::canEdit($this->record)
                && in_array($this->record->stage, $stages, true)
                && ! $this->record->refund_completed_at)
            ->action(function (array $data) use ($action) {
                abort_unless(CreditApplicationResource::canEdit($this->record), 403);
                $this->runCreditAction(fn () => $action($data), 'Perubahan tersimpan.');
            });
    }

    public function downloadCreditFile(string $slot)
    {
        $credit = $this->getRecord();
        abort_unless(CreditApplicationResource::canView($credit), 403);
        abort_unless($credit->order && $credit->usesInitialQr(), 404);
        abort_unless($slot === 'transfer' || isset(CreditApplication::DOCUMENTS[$slot]), 404);

        $path = $slot === 'transfer'
            ? $credit->shortfallPayment()?->proof_path
            : ($credit->documents[$slot] ?? null);
        $disk = Storage::disk('local');
        abort_unless($path && dirname($path) === 'credit/'.$credit->id && $disk->exists($path), 404);

        return $disk->download($path, $slot.'-'.$credit->id.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    protected function issueSpkAction(): Actions\Action
    {
        return Actions\Action::make('issue_spk')
            ->label('Terbitkan SPK')
            ->icon('heroicon-o-document-text')
            ->color('primary')
            ->visible(fn (): bool => $this->stageIs('spk'))
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->issueSpk($this->record, $data['notes'] ?? null),
                    'SPK berhasil diterbitkan. Tahap berikutnya: Survey.'
                );
            });
    }

    protected function recordSurveyAction(): Actions\Action
    {
        return Actions\Action::make('record_survey')
            ->label('Selesaikan Survey')
            ->icon('heroicon-o-clipboard-document-check')
            ->color('info')
            ->visible(fn (): bool => $this->stageIs('survey'))
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan Hasil Survey')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->recordSurvey($this->record, $data['notes'] ?? null),
                    'Survey tercatat. Menunggu persetujuan survey.'
                );
            });
    }

    protected function approveSurveyAction(): Actions\Action
    {
        return Actions\Action::make('approve_survey')
            ->label('Setujui Survey')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (): bool => $this->stageIs('survey_approved'))
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan Persetujuan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->approveSurvey($this->record, $data['notes'] ?? null),
                    'Survey disetujui. Tahap berikutnya: Persiapan Unit.'
                );
            });
    }

    protected function rejectSurveyAction(): Actions\Action
    {
        return Actions\Action::make('reject_survey')
            ->label('Tolak Pengajuan')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->visible(fn (): bool => $this->stageIs('survey_approved'))
            ->schema([
                Textarea::make('notes')
                    ->label('Alasan Penolakan')
                    ->rows(2)
                    ->required()
                    ->maxLength(1000),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->rejectSurvey($this->record, $data['notes'] ?? null),
                    'Pengajuan kredit ditolak.'
                );
            });
    }

    protected function recordPoAction(): Actions\Action
    {
        return Actions\Action::make('record_po')
            ->label('Catat PO Leasing')
            ->icon('heroicon-o-document-check')
            ->color('info')
            ->visible(fn (): bool => $this->record->status === CreditApplication::STATUS_IN_PROGRESS
                && ! $this->record->dpPayment()
                && $this->record->survey_approved_at !== null)
            ->schema([
                TextInput::make('leasing_name')
                    ->label('Nama Leasing')
                    ->required()
                    ->maxLength(255)
                    ->default(fn (): ?string => $this->record->leasing_name),
                TextInput::make('po_number')
                    ->label('No. PO Leasing')
                    ->required()
                    ->maxLength(255)
                    ->default(fn (): ?string => $this->record->po_number),
                DatePicker::make('po_date')
                    ->label('Tanggal PO')
                    ->required()
                    ->default(fn () => $this->record->po_date ?? now()),
                TextInput::make('dp_amount')
                    ->label('Nominal DP (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn (): float => (float) $this->record->order?->total)
                    ->helperText('Nominal DP yang harus dibayarkan customer langsung ke dealer.')
                    ->default(fn (): ?float => $this->record->dp_amount > 0 ? (float) $this->record->dp_amount : null),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->recordPo($this->record, $data),
                    'PO leasing berhasil dicatat.'
                );
            });
    }

    protected function prepareUnitAction(): Actions\Action
    {
        return Actions\Action::make('prepare_unit')
            ->label('Unit Disiapkan')
            ->icon('heroicon-o-cog-6-tooth')
            ->color('warning')
            ->visible(fn (): bool => $this->stageIs('unit_preparation'))
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->prepareUnit($this->record, $data['notes'] ?? null),
                    'Persiapan unit selesai. Tahap berikutnya: Pembayaran.'
                );
            });
    }

    protected function recordDpPaymentAction(): Actions\Action
    {
        return Actions\Action::make('record_dp')
            ->label('Catat DP Customer')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (): bool => $this->record->status === CreditApplication::STATUS_IN_PROGRESS
                && ! $this->record->dpPayment()
                && $this->record->unit_preparation_at !== null
                && $this->record->dp_amount > 0)
            ->schema([
                TextInput::make('amount')
                    ->label('Nominal DP (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn (): float => (float) $this->record->order?->total)
                    ->default(fn (): ?float => $this->record->dp_amount > 0 ? (float) $this->record->dp_amount : null),
                DatePicker::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->required()
                    ->default(now()),
                Select::make('method')
                    ->label('Metode')
                    ->options(CreditPayment::METHODS)
                    ->default('transfer')
                    ->required(),
                TextInput::make('reference')
                    ->label('Ref / No. Bukti Transfer')
                    ->maxLength(255)
                    ->nullable(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->recordDpPayment($this->record, $data, auth()->user()),
                    'DP dari customer berhasil dicatat.'
                );
            });
    }

    protected function recordPelunasanPaymentAction(): Actions\Action
    {
        return Actions\Action::make('record_pelunasan')
            ->label('Catat Pelunasan Leasing')
            ->icon('heroicon-o-banknotes')
            ->color('purple')
            ->visible(fn (): bool => $this->record->status === CreditApplication::STATUS_IN_PROGRESS
                && $this->record->dpPayment() !== null
                && $this->record->pelunasanPayment() === null)
            ->schema([
                TextInput::make('amount')
                    ->label('Nominal Pelunasan (Rp)')
                    ->numeric()
                    ->required()
                    ->minValue(1)
                    ->maxValue(fn (): float => max(0, (float) $this->record->order?->total - $this->record->totalPaid()))
                    ->default(fn (): float => max(0, (float) $this->record->order?->total - $this->record->totalPaid()))
                    ->helperText('Dibayarkan oleh pihak leasing ke dealer.'),
                DatePicker::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->required()
                    ->default(now()),
                Select::make('method')
                    ->label('Metode')
                    ->options(CreditPayment::METHODS)
                    ->default('transfer')
                    ->required(),
                TextInput::make('reference')
                    ->label('Ref / No. Bukti Transfer')
                    ->maxLength(255)
                    ->nullable(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->recordPelunasanPayment($this->record, $data, auth()->user()),
                    'Pelunasan dari leasing berhasil dicatat.'
                );
            });
    }

    protected function confirmPickupAction(): Actions\Action
    {
        return Actions\Action::make('confirm_pickup')
            ->label('Konfirmasi Pengambilan Unit')
            ->icon('heroicon-o-truck')
            ->color('success')
            ->visible(fn (): bool => $this->stageIs('unit_pickup'))
            ->schema([
                Textarea::make('notes')
                    ->label('Catatan')
                    ->rows(2)
                    ->maxLength(1000)
                    ->nullable(),
            ])
            ->action(function (array $data): void {
                $this->runCreditAction(
                    fn () => $this->service()->confirmPickup($this->record, $data['notes'] ?? null),
                    'Unit diambil customer. Pengajuan kredit selesai.'
                );
            });
    }

    private function stageIs(string $stage): bool
    {
        return $this->record->status === CreditApplication::STATUS_IN_PROGRESS
            && $this->record->currentStage() === $stage;
    }

    private function service(): CreditService
    {
        return app(CreditService::class);
    }

    /**
     * Jalankan aksi bisnis kredit: sukses → notifikasi hijau, aturan bisnis
     * dilanggar (CreditException) → notifikasi merah dengan pesan yang jelas.
     */
    private function runCreditAction(callable $callback, string $successTitle): void
    {
        try {
            $callback();
            $this->record->refresh();

            Notification::make()
                ->title($successTitle)
                ->success()
                ->send();
        } catch (CreditException $e) {
            Notification::make()
                ->title('Tidak dapat diproses')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }
}
