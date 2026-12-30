<?php

namespace App\Filament\Resources;


use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\CreditApplicationResource\Pages;
use App\Models\CreditApplication;
use App\Models\CreditPayment;
use BackedEnum;
use Filament\Actions;
use Filament\Infolists;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Admin pengajuan pembelian kredit (leasing).
 *
 * Menampilkan timeline tahapan (SPK → Survey → Persetujuan Survey →
 * Persiapan Unit → Pembayaran → Pengambilan Unit) dan pembayaran
 * terpisah antara customer (DP) dan leasing (pelunasan).
 */
class CreditApplicationResource extends Resource
{
    use HasModulePermissions;

    protected static string $permissionModule = 'credit_applications';

    protected static ?string $model = CreditApplication::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Kredit Kendaraan';

    protected static ?string $modelLabel = 'Pengajuan Kredit';

    protected static ?string $pluralModelLabel = 'Pengajuan Kredit';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['order.user', 'order.items', 'payments']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('application_no')
                    ->label('Pengajuan')
                    ->searchable()
                    ->copyable()
                    ->sortable()
                    ->description(fn (CreditApplication $record): string => $record->order
                        ? 'Order '.$record->order->order_no
                        : 'Pesanan sudah dihapus'),

                Tables\Columns\TextColumn::make('order.user.name')
                    ->label('Customer')
                    ->searchable(),

                Tables\Columns\TextColumn::make('stage')
                    ->label('Tahap')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'credit_cancelled' ? 'danger' : 'info')
                    ->formatStateUsing(fn (string $state): string => CreditApplication::stageLabelStatic($state)),

                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        CreditApplication::STATUS_IN_PROGRESS => 'warning',
                        CreditApplication::STATUS_COMPLETED => 'success',
                        CreditApplication::STATUS_REJECTED, CreditApplication::STATUS_REFUND => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        CreditApplication::STATUS_IN_PROGRESS => 'Diproses',
                        CreditApplication::STATUS_COMPLETED => 'Selesai',
                        CreditApplication::STATUS_REJECTED => 'Ditolak',
                        CreditApplication::STATUS_REFUND => 'CANCEL DP KEMBALI',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('dp_summary')
                    ->state(fn (CreditApplication $record): float => (float) ($record->leasing_dp_amount ?? $record->initial_dp_amount ?? $record->dp_amount))
                    ->label('DP')
                    ->money('IDR')
                    ->description(fn (CreditApplication $record): string => $record->leasing_name ?: 'Leasing belum dipilih'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('stage')
                    ->label('Tahap')
                    ->options(CreditApplication::STAGES + CreditApplication::WORKFLOW_STAGES),

                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        CreditApplication::STATUS_IN_PROGRESS => 'Diproses',
                        CreditApplication::STATUS_COMPLETED => 'Selesai',
                        CreditApplication::STATUS_REJECTED => 'Ditolak',
                                        CreditApplication::STATUS_REFUND => 'CANCEL DP KEMBALI',
                    ]),
            ])
            ->actions([
                Actions\Action::make('track_order')
                    ->label('Lacak Pesanan')
                    ->icon('heroicon-o-map')
                    ->modalHeading('Lacak Pesanan')
                    ->modalWidth('2xl')
                    ->stickyModalHeader()
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (CreditApplication $record) => view(
                        'filament.resources.credit-application.order-timeline',
                        ['record' => $record],
                    )),
                Actions\ViewAction::make()->label('Buka Pengajuan'),
                Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->modalHeading('Hapus pengajuan kredit?')
                    ->modalDescription('Pengajuan dan catatan pembayaran kredit akan dihapus. Pesanan terkait tetap tersimpan.')
                    ->modalSubmitActionLabel('Hapus pengajuan'),
            ])
            ->bulkActions([]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Pesanan terkait tidak ditemukan')
                    ->description('Pesanan terkait sudah tidak tersedia. Hubungi admin untuk memeriksa data pengajuan ini.')
                    ->visible(fn (CreditApplication $record): bool => ! $record->order)
                    ->schema([]),
                Section::make('Informasi Pengajuan')
                    ->visible(fn (CreditApplication $record) => ! $record->usesInitialQr())
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('application_no')
                                    ->label('No. Pengajuan')
                                    ->copyable(),
                                Infolists\Components\TextEntry::make('status')
                                    ->label('Status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        CreditApplication::STATUS_IN_PROGRESS => 'warning',
                                        CreditApplication::STATUS_COMPLETED => 'success',
                                        CreditApplication::STATUS_REJECTED, CreditApplication::STATUS_REFUND => 'danger',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        CreditApplication::STATUS_IN_PROGRESS => 'Diproses',
                                        CreditApplication::STATUS_COMPLETED => 'Selesai',
                                        CreditApplication::STATUS_REJECTED => 'Ditolak',
                        CreditApplication::STATUS_REFUND => 'CANCEL DP KEMBALI',
                                        default => $state,
                                    }),
                                Infolists\Components\TextEntry::make('stage')
                                    ->label('Tahap Saat Ini')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'spk' => 'gray',
                                        'survey' => 'info',
                                        'survey_approved' => 'purple',
                                        'unit_preparation' => 'warning',
                                        'payment' => 'orange',
                                        'unit_pickup' => 'success',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => CreditApplication::stageLabelStatic($state)),
                            ]),
                        Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('order.order_no')
                                    ->label('Order No'),
                                Infolists\Components\TextEntry::make('order.user.name')
                                    ->label('Customer'),
                                Infolists\Components\TextEntry::make('order_value')
                                    ->state(fn (CreditApplication $record) => $record->order ? $record->orderValue() : null)
                                    ->placeholder('Pesanan tidak tersedia')
                                    ->label('Total Pesanan')
                                    ->money('IDR'),
                            ]),
                        Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('leasing_name')
                                    ->label('Leasing')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('po_number')
                                    ->label('No. PO Leasing')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('po_date')
                                    ->label('Tanggal PO')
                                    ->date('d M Y')
                                    ->placeholder('-'),
                            ]),
                        Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('effective_dp')
                                    ->state(fn (CreditApplication $record) => $record->usesInitialQr() ? $record->leasing_dp_amount : $record->dp_amount)
                                    ->label('Nominal DP (dari Leasing)')
                                    ->money('IDR'),
                                Infolists\Components\TextEntry::make('total_paid')
                                    ->label('Total Tercatat')
                                    ->state(fn (CreditApplication $record): string => 'Rp '.number_format($record->totalPaid(), 0, ',', '.')),
                                Infolists\Components\TextEntry::make('sisa_amount')
                                    ->label('Sisa Belum Dibayar')
                                    ->state(fn (CreditApplication $record): string => $record->order
                                        ? 'Rp '.number_format($record->sisaAmount(), 0, ',', '.')
                                        : 'Pesanan tidak tersedia'),
                            ]),
                    ]),

                Section::make('Simulasi, DP, dan Tagihan')
                    ->visible(fn (CreditApplication $record) => ! $record->usesInitialQr())
                    ->columns(3)
                    ->schema([
                        Infolists\Components\TextEntry::make('initial_dp_amount')->label('DP awal')->money('IDR'),
                        Infolists\Components\TextEntry::make('initial_dp_at')->label('DP awal diterima')->dateTime(),
                        Infolists\Components\TextEntry::make('simulation_dp')->label('DP simulasi')->money('IDR'),
                        Infolists\Components\TextEntry::make('credit_tenor')->label('Tenor (bulan)'),
                        Infolists\Components\TextEntry::make('annual_rate')->label('Bunga flat per tahun (%)'),
                        Infolists\Components\TextEntry::make('additional_fees')->label('Biaya tambahan')->money('IDR'),
                        Infolists\Components\TextEntry::make('monthly_installment')->label('Estimasi cicilan per bulan')->money('IDR'),
                        Infolists\Components\TextEntry::make('simulation_approved_at')->label('Simulasi disetujui')->dateTime(),
                        Infolists\Components\TextEntry::make('documents_sent_at')->label('Dokumen dikirim')->dateTime(),
                        Infolists\Components\TextEntry::make('dp_shortfall_amount')->label('Kekurangan DP')->money('IDR'),
                        Infolists\Components\TextEntry::make('shortfall_paid_at')->label('DP leasing terpenuhi')->dateTime(),
                        Infolists\Components\TextEntry::make('leasing_settlement_amount')->label('Tagihan leasing')->money('IDR'),
                        Infolists\Components\TextEntry::make('invoice_sent_at')->label('Tagihan dikirim')->dateTime(),
                        Infolists\Components\TextEntry::make('refund_completed_at')->label('Refund manual dicatat')->dateTime(),
                        Infolists\Components\TextEntry::make('refund_reference')->label('Referensi refund'),
                    ]),

                Section::make('Timeline Proses Pembelian Kredit')
                    ->visible(fn (CreditApplication $record) => ! $record->usesInitialQr())
                    ->description('Urutan tahapan: SPK → Survey → Persetujuan Survey → Persiapan Unit → Pembayaran → Pengambilan Unit.')
                    ->schema(
                        collect(array_keys(CreditApplication::STAGES))
                            ->map(fn (string $key, int $index) => Infolists\Components\TextEntry::make(CreditApplication::stageTimestampColumn($key))
                                ->label(($index + 1).'. '.CreditApplication::stageLabelStatic($key).' — '.CreditApplication::stageDescription($key))
                                ->formatStateUsing(fn ($state) => $state ? $state->format('d M Y H:i') : 'Belum selesai')
                                ->color(fn ($state) => $state ? 'success' : 'gray')
                                ->weight('medium'))
                            ->all()
                    ),

                Section::make('Pembayaran — DP (Customer) & Pelunasan (Leasing)')
                    ->visible(fn (CreditApplication $record) => ! $record->usesInitialQr())
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('payments')
                            ->label('')
                            ->schema([
                                Grid::make(6)
                                    ->schema([
                                        Infolists\Components\TextEntry::make('type')
                                            ->label('Jenis')
                                            ->badge()
                                            ->color(fn (string $state): string => $state === CreditPayment::TYPE_DP ? 'info' : 'success')
                                            ->formatStateUsing(fn (CreditPayment $record): string => $record->typeLabel()),
                                        Infolists\Components\TextEntry::make('payer_type')
                                            ->label('Dibayar Oleh')
                                            ->badge()
                                            ->color(fn (string $state): string => $state === CreditPayment::PAYER_CUSTOMER ? 'warning' : 'purple')
                                            ->formatStateUsing(fn (string $state): string => $state === CreditPayment::PAYER_CUSTOMER ? 'Customer' : 'Leasing'),
                                        Infolists\Components\TextEntry::make('amount')
                                            ->label('Nominal')
                                            ->money('IDR'),
                                        Infolists\Components\TextEntry::make('paid_at')
                                            ->label('Tanggal Bayar')
                                            ->dateTime('d M Y H:i')
                                            ->placeholder('-'),
                                        Infolists\Components\TextEntry::make('method')
                                            ->label('Metode')
                                            ->formatStateUsing(fn (?string $state) => CreditPayment::METHODS[$state] ?? ($state ?: '-'))
                                            ->placeholder('-'),
                                        Infolists\Components\TextEntry::make('reference')
                                            ->label('Ref / No. Bukti')
                                            ->placeholder('-'),
                                    ]),
                                Infolists\Components\TextEntry::make('notes')
                                    ->label('Catatan')
                                    ->columnSpanFull()
                                    ->placeholder('-'),
                            ])
                            ->columns(1)
                            ->placeholder('Belum ada pembayaran tercatat.'),
                        Grid::make(3)
                            ->schema([
                                Infolists\Components\TextEntry::make('dp_summary')
                                    ->label('DP Tercatat (Customer)')
                                    ->state(fn (CreditApplication $record): string => $record->dpPayment()
                                        ? 'Rp '.number_format((float) $record->dpPayment()->amount, 0, ',', '.')
                                        : 'Belum ada'),
                                Infolists\Components\TextEntry::make('pelunasan_summary')
                                    ->label('Pelunasan Tercatat (Leasing)')
                                    ->state(fn (CreditApplication $record): string => $record->pelunasanPayment()
                                        ? 'Rp '.number_format((float) $record->pelunasanPayment()->amount, 0, ',', '.')
                                        : 'Belum ada'),
                                Infolists\Components\TextEntry::make('total_summary')
                                    ->label('Total Tercatat')
                                    ->state(fn (CreditApplication $record): string => 'Rp '.number_format($record->totalPaid(), 0, ',', '.')),
                            ]),
                    ]),

                Section::make('Catatan')
                    ->visible(fn (CreditApplication $record) => ! $record->usesInitialQr())
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')
                            ->label('')
                            ->getStateUsing(fn (CreditApplication $record) => $record->notes ?: 'Tidak ada catatan.')
                            ->columnSpanFull(),
                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Diajukan Pada')
                            ->dateTime('d M Y H:i'),
                    ]),
                self::workflowProgressTabs(),
            ])
            ->columns(1);
    }

    private static function workflowProgressTabs(): Tabs
    {
        $progresses = [
            ['key' => 'initial_dp', 'label' => 'DP Awal', 'fields' => [
                ['initial_dp_amount', 'Nominal DP Awal', true], ['initial_dp_at', 'DP Awal Diterima', false],
            ]],
            ['key' => 'simulation', 'label' => 'Simulasi', 'fields' => [
                ['simulation_published_at', 'Simulasi Dikirim', false], ['simulation_dp', 'DP Simulasi', true],
                ['credit_tenor', 'Tenor (bulan)', false], ['annual_rate', 'Bunga Flat (% per tahun)', false],
                ['additional_fees', 'Biaya Tambahan', true], ['monthly_installment', 'Cicilan per Bulan', true],
                ['simulation_approved_at', 'Disetujui Customer', false],
            ]],
            ['key' => 'credit_documents', 'label' => 'Dokumen', 'fields' => [
                ['documents_submitted_at', 'Dokumen Diajukan Customer', false],
                ['documents_sent_at', 'Dokumen Dikirim ke Leasing', false],
            ]],
            ['key' => 'leasing_survey', 'label' => 'Persetujuan Leasing', 'fields' => [
                ['survey_at', 'Survey Leasing', false], ['survey_approved_at', 'Leasing Menyetujui', false],
                ['po_number', 'Nomor PO Leasing', false], ['po_date', 'Tanggal PO', false],
                ['leasing_dp_amount', 'DP Sesuai Leasing', true],
            ]],
            ['key' => 'dp_shortfall', 'label' => 'Kekurangan DP', 'fields' => [
                ['dp_shortfall_amount', 'Nominal Kekurangan DP', true],
                ['shortfall_paid_at', 'Pembayaran Kekurangan DP Diverifikasi', false],
            ]],
            ['key' => 'leasing_invoice', 'label' => 'Penagihan Leasing', 'fields' => [
                ['leasing_settlement_amount', 'Nominal Tagihan Leasing', true],
                ['invoice_sent_at', 'Tagihan Dikirim', false],
            ]],
            ['key' => 'leasing_settlement', 'label' => 'Pelunasan Leasing', 'fields' => [
                ['payment_at', 'Pelunasan Leasing Diterima', false],
            ]],
            ['key' => 'credit_cancelled', 'label' => 'Pengembalian DP', 'fields' => [
                ['refund_reference', 'Referensi pengembalian', false], ['refund_completed_at', 'DP dikembalikan', false],
            ]],
            ['key' => 'unit_pickup', 'label' => 'Penyerahan Unit', 'fields' => [
                ['unit_pickup_at', 'Unit Diserahkan', false],
            ]],
        ];

        return Tabs::make('Progress Pengajuan Kredit')
            ->persistTabInQueryString()
            ->activeTab(fn (CreditApplication $record): int => match ($record->stage) {
                'initial_dp' => 1,
                'simulation', 'simulation_review' => 2,
                'credit_documents', 'documents_submitted' => 3,
                'leasing_survey' => 4,
                'dp_shortfall', 'shortfall_review' => 5,
                'leasing_invoice' => 6,
                'leasing_settlement' => 7,
                default => 8,
            })
            ->tabs(collect($progresses)->map(fn (array $progress): Tab => Tab::make($progress['label'])
                ->visible(fn (CreditApplication $record) => match ($progress['key']) {
                    'credit_cancelled' => $record->stage === 'credit_cancelled',
                    'unit_pickup' => $record->stage !== 'credit_cancelled',
                    default => true,
                })
                ->schema([
                    self::workflowApplicationInfo(),
                    Section::make('Progress '.$progress['label'])
                        ->key('progress_'.$progress['key'])
                        ->footerActions([fn ($livewire) => $livewire instanceof Pages\ViewCreditApplication
                            ? $livewire->progressActions($progress['key']) : []])
                        ->columns(2)
                        ->schema(collect($progress['fields'])->map(
                            function (array $field) {
                                $entry = Infolists\Components\TextEntry::make($field[0])->label($field[1]);
                                if ($field[2]) {
                                    $entry->money('IDR');
                                } elseif (str_ends_with($field[0], '_at')) {
                                    $entry->dateTime('d M Y H:i');
                                } elseif ($field[0] === 'po_date') {
                                    $entry->date('d M Y');
                                }

                                return $entry->placeholder('-');
                            },
                        )->when($progress['key'] === 'credit_documents', fn ($entries) => $entries->push(
                            Infolists\Components\ViewEntry::make('uploaded_files')
                                ->hiddenLabel()->columnSpanFull()->view('filament.credit.uploaded-files')
                        ))->all()),
                ]))->all())
            ->visible(fn (CreditApplication $record) => $record->usesInitialQr());
    }

    private static function workflowApplicationInfo(): Section
    {
        return Section::make('Informasi Pengajuan')
            ->columns(3)
            ->schema([
                Infolists\Components\TextEntry::make('application_no')->label('No. Pengajuan')->copyable(),
                Infolists\Components\TextEntry::make('order.order_no')->label('Order No'),
                Infolists\Components\TextEntry::make('order.user.name')->label('Customer'),
                Infolists\Components\TextEntry::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (CreditApplication $record) => $record->statusLabel()),
                Infolists\Components\TextEntry::make('stage')
                    ->label('Tahap Saat Ini')->badge()
                    ->formatStateUsing(fn (string $state) => CreditApplication::stageLabelStatic($state)),
                Infolists\Components\TextEntry::make('order_value')
                    ->label('Total Pesanan')->state(fn (CreditApplication $record) => $record->order ? $record->orderValue() : null)
                    ->money('IDR')->placeholder('Pesanan tidak tersedia'),
                Infolists\Components\TextEntry::make('leasing_name')->label('Leasing')->placeholder('-'),
                Infolists\Components\TextEntry::make('po_number')->label('No. PO Leasing')->placeholder('-'),
                Infolists\Components\TextEntry::make('po_date')->label('Tanggal PO')->date('d M Y')->placeholder('-'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCreditApplications::route('/'),
            'view' => Pages\ViewCreditApplication::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->where('status', CreditApplication::STATUS_IN_PROGRESS)
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
