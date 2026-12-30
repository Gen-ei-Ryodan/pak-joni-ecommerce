<?php

namespace App\Filament\Resources;


use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Exports\OrderExport;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Services\OrderService;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Infolists;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

class OrderResource extends Resource
{
    use HasModulePermissions;

    protected static string $permissionModule = 'orders';

    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'Orders';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 1;

    public static function shouldRegisterNavigation(): bool
    {
        return true;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['creditApplication', 'adminVerifier']);
    }

    /**
     * Aksi verifikasi/konfirmasi pelunasan transfer manual oleh admin.
     */
    public static function verifyPelunasanAction(): Actions\Action
    {
        return Actions\Action::make('verify_pelunasan')
            ->label('Verifikasi Pelunasan')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->visible(fn (Order $record) => (auth()->user()?->hasPermission('orders.update') ?? false)
                && ! $record->creditApplication?->usesInitialQr()
                && $record->hasTransferProof()
                && ! $record->isPelunasanVerified()
                && (float) $record->remaining_amount > 0)
            ->requiresConfirmation()
            ->modalHeading('Konfirmasi Pelunasan Transfer')
            ->modalDescription('Pastikan bukti transfer sesuai dengan nominal kekurangan. Order akan ditandai lunas.')
            ->modalSubmitActionLabel('Konfirmasi Lunas')
            ->action(function (Order $record) {
                abort_if($record->creditApplication?->usesInitialQr(), 403);

                $data = [
                    'remaining_amount' => 0,
                    'payment_status' => 'paid',
                    'paid_at' => $record->paid_at ?? now(),
                    'indent_status' => $record->is_indent ? 'paid_full' : $record->indent_status,
                    'transfer_verified_at' => now(),
                    'transfer_verified_by' => auth()->id(),
                ];

                if ($record->status === 'unpaid') {
                    app(OrderService::class)->markAsPaid($record, $data);
                } else {
                    $record->update($data);
                }

                $record->payment()->update(['status' => 'success']);

                Notification::make()
                    ->title('Pelunasan Dikonfirmasi')
                    ->body("Order {$record->order_no} dinyatakan lunas.")
                    ->success()
                    ->send();
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordUrl(fn (Order $record): ?string => static::canView($record) ? static::getUrl('view', ['record' => $record]) : null)
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_no')
                    ->label('Order No')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('purchase_type')
                    ->label('Tipe')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        Order::PURCHASE_TYPE_CREDIT => 'purple',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (?string $state): string => $state === Order::PURCHASE_TYPE_CREDIT ? 'Kredit' : 'Tunai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'unpaid' => 'warning',
                        'paid' => 'info',
                        'processing' => 'purple',
                        'shipped' => 'orange',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'unpaid' => 'Unpaid',
                        'paid' => 'Dibayar',
                        'processing' => 'Diproses',
                        'shipped' => 'Dikirim',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                        default => $state,
                    }),

                Tables\Columns\TextColumn::make('payment_status')
                    ->label('Payment')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'pending' => 'warning',
                        'paid' => 'success',
                        'failed' => 'danger',
                        'expired' => 'gray',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'pending' => 'Menunggu',
                        'paid' => 'Lunas',
                        'dp_paid' => 'DP Terbayar',
                        'failed' => 'Gagal',
                        'expired' => 'Kedaluwarsa',
                        default => $state,
                    }),

                Tables\Columns\IconColumn::make('is_admin_verified')
                    ->label('Verif')
                    ->boolean()
                    ->sortable(),

                Tables\Columns\TextColumn::make('shipping_type')
                    ->label('Pengiriman')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'dealer_pickup' => 'success',
                        default => 'info',
                    })
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'dealer_pickup' => 'Ambil di Dealer',
                        default => 'Kurir',
                    }),

                Tables\Columns\TextColumn::make('total')
                    ->label('Total')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('dp_amount')
                    ->label('DP (50%)')
                    ->money('IDR')
                    ->visible(fn ($record) => $record?->is_indent ?? false),

                Tables\Columns\TextColumn::make('remaining_amount')
                    ->label('Sisa')
                    ->money('IDR')
                    ->visible(fn ($record) => ($record?->is_indent ?? false) && $record->remaining_amount > 0),

                Tables\Columns\TextColumn::make('indent_status')
                    ->label('Indent')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'waiting_stock' => 'warning',
                        'ready_for_delivery' => 'info',
                        'waiting_payment' => 'orange',
                        'paid_full' => 'success',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (?string $state): string => $state ? Order::indentStatusLabelStatic($state) : '-')
                    ->visible(fn ($record) => $record?->is_indent ?? false),

                Tables\Columns\TextColumn::make('transfer_verified_at')
                    ->label('Pelunasan')
                    ->state(fn (?Order $record): string => $record?->isPelunasanVerified() ? 'Terverifikasi' : 'Menunggu Verifikasi')
                    ->badge()
                    ->color(fn (?Order $record): string => $record?->isPelunasanVerified() ? 'success' : 'warning')
                    ->visible(fn (?Order $record): bool => $record?->hasTransferProof() ?? false),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Date')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status Pesanan')
                    ->options([
                        'unpaid' => 'Belum Dibayar',
                        'paid' => 'Dibayar',
                        'processing' => 'Diproses',
                        'shipped' => 'Dikirim',
                        'completed' => 'Selesai',
                        'cancelled' => 'Dibatalkan',
                    ])
                    ->searchable(),

                Tables\Filters\SelectFilter::make('payment_status')
                    ->label('Status Pembayaran')
                    ->options([
                        'pending' => 'Menunggu',
                        'paid' => 'Lunas',
                        'dp_paid' => 'DP Terbayar',
                        'failed' => 'Gagal',
                        'expired' => 'Kedaluwarsa',
                    ])
                    ->searchable(),

                Tables\Filters\SelectFilter::make('purchase_type')
                    ->label('Tipe Pembelian')
                    ->options([
                        Order::PURCHASE_TYPE_CASH => 'Tunai',
                        Order::PURCHASE_TYPE_CREDIT => 'Kredit',
                    ]),
            ])
            ->filtersFormColumns(1)
            ->headerActions([
                Actions\Action::make('export_orders')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->visible(fn (): bool => auth()->user()?->hasPermission('orders.export') ?? false)
                    ->action(function () {
                        abort_unless(auth()->user()?->hasPermission('orders.export'), 403);
                        $export = new OrderExport;
                        $fileName = $export->export();

                        return redirect()->to(Storage::disk('public')->url('exports/'.$fileName));
                    }),
            ])
            ->actions([
                Actions\ActionGroup::make([
                    Actions\EditAction::make()
                        ->label('Edit'),
                    Actions\Action::make('view_transfer_proof')
                        ->label('Lihat Bukti Transfer')
                        ->icon('heroicon-o-eye')
                        ->color('info')
                        ->visible(fn (Order $record): bool => $record->hasTransferProof()
                            && (auth()->user()?->hasPermission('orders.update') ?? false))
                        ->url(fn (Order $record): string => Storage::disk('public')->url($record->transfer_proof_path))
                        ->openUrlInNewTab(),
                    Actions\Action::make('verify_order_documents')
                        ->label('Verifikasi Dokumen')
                        ->icon('heroicon-o-check-badge')
                        ->color('success')
                        ->visible(fn (Order $record): bool => ! $record->is_admin_verified
                            && (auth()->user()?->hasPermission('orders.update') ?? false))
                        ->requiresConfirmation()
                        ->modalHeading('Verifikasi Data Faktur & SPK')
                        ->modalDescription('Pastikan nomor rangka dan nomor mesin sudah diisi serta data faktur dan SPK sudah benar.')
                        ->action(function (Order $record): void {
                            abort_unless(auth()->user()?->hasPermission('orders.update'), 403);
                            $record->update([
                                'is_admin_verified' => true,
                                'admin_verified_at' => now(),
                                'admin_verified_by' => auth()->id(),
                            ]);
                            Notification::make()
                                ->title('Dokumen berhasil diverifikasi')
                                ->success()
                                ->send();
                        }),
                    self::verifyPelunasanAction(),
                    Actions\DeleteAction::make()
                        ->label('Hapus'),
                    Actions\Action::make('print_motor_invoice')
                        ->label('Cetak Faktur Motor')
                        ->icon('heroicon-o-document-arrow-down')
                        ->visible(fn (Order $record) => $record->hasVehicle() && ($record->isFullyPaid() || $record->status === 'completed'))
                        ->url(fn (Order $record): string => route('admin.orders.motor-invoice', ['order' => $record]))
                        ->openUrlInNewTab(),
                    Actions\Action::make('print_spk')
                        ->label('Cetak SPK')
                        ->icon('heroicon-o-clipboard-document-check')
                        ->visible(fn (Order $record) => $record->hasVehicle())
                        ->url(fn (Order $record): string => route('admin.orders.spk', ['order' => $record]))
                        ->openUrlInNewTab(),
                    Actions\Action::make('print_receipt_dp')
                        ->label('Cetak Kwitansi DP')
                        ->icon('heroicon-o-receipt-percent')
                        ->visible(fn (Order $record) => ($record->dp_amount > 0) && ($record->isDpPaid() || $record->isFullyPaid() || $record->paid_at !== null))
                        ->url(fn (Order $record): string => route('admin.orders.receipt', ['order' => $record, 'type' => 'dp']))
                        ->openUrlInNewTab(),
                    Actions\Action::make('print_receipt_lns')
                        ->label('Cetak Kwitansi Pelunasan')
                        ->icon('heroicon-o-receipt-percent')
                        ->visible(fn (Order $record) => $record->isFullyPaid() || $record->status === 'completed')
                        ->url(fn (Order $record): string => route('admin.orders.receipt', ['order' => $record, 'type' => 'lns']))
                        ->openUrlInNewTab(),
                    Actions\Action::make('process_stage')
                    ->label(fn (Order $record) => match ($record->status) {
                        'paid' => 'Proses Pesanan',
                        'processing' => $record->isDealerPickup() ? 'Siap Diambil' : 'Kirim Pesanan',
                        'shipped' => 'Selesaikan Pesanan',
                        default => 'Proses Pesanan / Siap Diambil',
                    })
                    ->icon('heroicon-o-arrow-path')
                    ->color('success')
                    ->visible(fn (Order $record) => match ($record->status) {
                        'paid' => $record->canTransitionTo('processing'),
                        'processing' => $record->canTransitionTo('shipped'),
                        'shipped' => $record->canTransitionTo('completed'),
                        default => false,
                    })
                    ->requiresConfirmation()
                    ->action(function (Order $record) {
                        $service = app(OrderService::class);
                        if ($record->status === 'paid') {
                            $service->processOrder($record);
                        } elseif ($record->status === 'processing') {
                            $service->markAsShipped($record, $record->isDealerPickup() ? 'dealer_pickup' : 'kurir', $record->isDealerPickup() ? 'Siap Diambil' : '-');
                        } elseif ($record->status === 'shipped') {
                            $service->markAsCompleted($record);
                        }
                    }),
                    Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Order $record) => (auth()->user()?->hasPermission('orders.cancel') ?? false)
                        && $record->canTransitionTo('cancelled'))
                    ->requiresConfirmation()
                    ->action(function (Order $record) {
                        app(OrderService::class)->cancelOrder($record);
                    }),
            ])
                ->label('Aksi')
                ->icon('heroicon-m-ellipsis-vertical')
                ->color('gray')
                ->button()
                ->dropdownPlacement('bottom-end'),
            ])
            ->bulkActions([]);
    }

    public static function form(Schema $schema): Schema
    {
        $autoFill = fn (?Order $record, string $key, $default = null) => $record?->motorInvoiceData()[$key] ?? $default;
        $autoSpk = fn (?Order $record, string $key, $default = null) => $record?->spkData()[$key] ?? $default;

        return $schema->schema([
            Section::make('Verifikasi Dokumen Faktur & SPK')
                ->description('Gerbang verifikasi admin untuk merilis izin cetak dokumen kepada customer.')
                ->columnSpanFull()
                ->schema([
                    Forms\Components\Toggle::make('is_admin_verified')
                        ->label('Verifikasi Data Faktur & SPK (Rilis Cetak ke Customer)')
                        ->helperText('Aktifkan setelah nomor rangka dan nomor mesin telah diisi dengan benar. Customer hanya bisa mencetak Faktur dan SPK setelah diverifikasi.')
                        ->default(false),
                    Forms\Components\Toggle::make('needs_tax_invoice')
                        ->label('Customer Membutuhkan Faktur Pajak')
                        ->disabled(),
                ]),

            Section::make('Faktur Pembelian Sepeda Motor')
                ->description('Data faktur pembelian sepeda motor. Kolom yang masih kosong otomatis terisi dari data order.')
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('invoice_no')
                        ->label('Nomor Faktur')
                        ->default(fn (?Order $record) => $autoFill($record, 'invoice_no', Order::generateMotorInvoiceNumber()))
                        ->placeholder(fn (?Order $record) => $autoFill($record, 'invoice_no', Order::generateMotorInvoiceNumber()))
                        ->unique(ignoreRecord: true),

                    Forms\Components\DatePicker::make('invoice_date')
                        ->label('Tanggal Faktur')
                        ->default(fn (?Order $record) => $autoFill($record, 'invoice_date', now()->toDateString())),

                    Forms\Components\TextInput::make('chassis_no')
                        ->label('Nomor Rangka (Chassis No)')
                        ->placeholder('Contoh: MH1JM8118NK123456'),

                    Forms\Components\TextInput::make('engine_no')
                        ->label('Nomor Mesin (Engine No)')
                        ->placeholder('Contoh: JM81E111111'),

                    Forms\Components\TextInput::make('buyer_nik')
                        ->label('NIK Pembeli')
                        ->maxLength(32),

                    Forms\Components\TextInput::make('buyer_name')
                        ->label('Nama Pembeli')
                        ->default(fn (?Order $record) => $autoFill($record, 'buyer_name')),

                    Forms\Components\Textarea::make('buyer_address')
                        ->label('Alamat Pembeli')
                        ->rows(3)
                        ->default(fn (?Order $record) => $autoFill($record, 'buyer_address')),

                    Forms\Components\Textarea::make('notes')
                        ->label('Catatan')
                        ->rows(4)
                        ->default(fn (?Order $record) => $autoFill($record, 'notes', Order::DEFAULT_MOTOR_INVOICE_NOTES)),

                    Forms\Components\TextInput::make('signatory_name')
                        ->label('Penandatangan')
                        ->default(fn (?Order $record) => $autoFill($record, 'signatory_name', 'JONI')),
                ])->columns(2),

            Section::make('Surat Pesanan Kendaraan (SPK)')
                ->description('Data Surat Pesanan Kendaraan (SPK), data pemesan/STNK, skema pembayaran, dan kelengkapan berkas fisik.')
                ->columnSpanFull()
                ->schema([
                    Forms\Components\TextInput::make('spk_no')
                        ->label('Nomor SPK')
                        ->default(fn (?Order $record) => $autoSpk($record, 'spk_no', $record?->order_no)),

                    Forms\Components\DatePicker::make('spk_date')
                        ->label('Tanggal SPK')
                        ->default(fn (?Order $record) => $autoSpk($record, 'spk_date', now()->toDateString())),

                    Forms\Components\DatePicker::make('spk_order_date')
                        ->label('Tanggal Pemesanan')
                        ->default(fn (?Order $record) => $autoSpk($record, 'spk_order_date', now()->toDateString())),

                    Forms\Components\FileUpload::make('ktp_image_path')
                        ->label('Foto KTP Customer')
                        ->image()
                        ->disk('public')
                        ->directory('ktp')
                        ->columnSpanFull()
                        ->helperText('Foto KTP asli yang diunggah oleh customer pada saat checkout SPK.'),

                    Forms\Components\TextInput::make('stnk_name')
                        ->label('Nama di STNK / BPKB')
                        ->helperText('Nama pemilik kendaraan yang tercantum pada STNK/BPKB.')
                        ->default(fn (?Order $record) => $autoSpk($record, 'stnk_name')),

                    Forms\Components\Textarea::make('stnk_address')
                        ->label('Alamat di STNK / BPKB')
                        ->rows(2)
                        ->default(fn (?Order $record) => $autoSpk($record, 'stnk_address')),

                    Forms\Components\TextInput::make('motor_color')
                        ->label('Warna Kendaraan')
                        ->default(fn (?Order $record) => $autoSpk($record, 'motor_color', '-')),

                    Forms\Components\TextInput::make('manufacturing_year')
                        ->label('Tahun Rakitan')
                        ->default(fn (?Order $record) => $autoSpk($record, 'manufacturing_year', date('Y'))),

                    Forms\Components\Select::make('spk_payment_type')
                        ->label('Metode Pembayaran')
                        ->options([
                            'cash' => 'Tunai (Cash)',
                            'credit' => 'Kredit (Leasing)',
                        ])
                        ->default(fn (?Order $record) => $autoSpk($record, 'payment_type', 'cash')),

                    Forms\Components\TextInput::make('leasing_provider')
                        ->label('Nama Leasing / Pembiayaan')
                        ->placeholder('Contoh: Pegadaian, Adira, FIF')
                        ->default(fn (?Order $record) => $autoSpk($record, 'leasing_provider')),

                    Forms\Components\TextInput::make('spk_dp_amount')
                        ->label('Nominal DP (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(fn (?Order $record) => $autoSpk($record, 'dp_amount', 0)),

                    Forms\Components\TextInput::make('credit_tenor')
                        ->label('Tenor Kredit')
                        ->placeholder('Contoh: 12 Bulan, 24 Bulan, 36 Bulan')
                        ->default(fn (?Order $record) => $autoSpk($record, 'credit_tenor')),

                    Forms\Components\TextInput::make('monthly_installment')
                        ->label('Angsuran per Bulan (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(fn (?Order $record) => $autoSpk($record, 'monthly_installment')),

                    Forms\Components\TextInput::make('booking_fee')
                        ->label('Uang Tanda Jadi / Booking Fee (Rp)')
                        ->numeric()
                        ->prefix('Rp')
                        ->default(fn (?Order $record) => $autoSpk($record, 'booking_fee', 500000)),

                    Forms\Components\CheckboxList::make('spk_checklist_docs')
                        ->label('Checklist Berkas Persyaratan')
                        ->options([
                            'ktp_suami' => 'KTP Suami',
                            'ktp_istri' => 'KTP Istri',
                            'kartu_keluarga' => 'Kartu Keluarga',
                            'slip_gaji' => 'Slip Gaji',
                            'rekening_listrik' => 'Rekening Listrik',
                            'bukti_pbb' => 'Bukti PBB',
                            'rekening_tabungan_3_bulan' => 'Rekening Tabungan 3 Bulan',
                        ])
                        ->columns(4)
                        ->columnSpanFull()
                        ->default(fn (?Order $record) => $record?->spk_checklist_docs
                            ?? ($record?->isCredit() ? ['ktp_suami', 'kartu_keluarga', 'slip_gaji', 'rekening_listrik', 'bukti_pbb'] : [])),

                    Forms\Components\Textarea::make('spk_notes')
                        ->label('Catatan SPK')
                        ->rows(3)
                        ->columnSpanFull()
                        ->default(fn (?Order $record) => $autoSpk($record, 'spk_notes')),
                ])->columns(2),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Ringkasan pesanan')
                    ->schema([
                        Grid::make(['md' => 3])
                            ->schema([
                                Infolists\Components\TextEntry::make('order_no')
                                    ->label('Nomor pesanan')
                                    ->copyable(),
                                Infolists\Components\TextEntry::make('status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'unpaid' => 'warning',
                                        'paid' => 'info',
                                        'processing' => 'purple',
                                        'shipped' => 'orange',
                                        'completed' => 'success',
                                        'cancelled' => 'danger',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'unpaid' => 'Unpaid',
                                        'paid' => 'Paid',
                                        'processing' => 'Processing',
                                        'shipped' => 'Shipped',
                                        'completed' => 'Completed',
                                        'cancelled' => 'Cancelled',
                                        default => $state,
                                    }),
                                Infolists\Components\TextEntry::make('created_at')
                                    ->label('Tanggal pesanan')
                                    ->dateTime('d M Y, H:i'),
                            ]),

                        Grid::make(['md' => 3])
                            ->schema([
                                Infolists\Components\TextEntry::make('user.name')
                                    ->label('Nama pelanggan'),
                                Infolists\Components\TextEntry::make('user.email')
                                    ->label('Email pelanggan'),
                                Infolists\Components\TextEntry::make('payment_method')
                                    ->label('Metode pembayaran')
                                    ->formatStateUsing(fn (?string $state) => $state ? strtoupper($state) : '-'),
                            ]),

                        Grid::make(['md' => 3])
                            ->schema([
                                Infolists\Components\IconEntry::make('is_admin_verified')
                                    ->label('Verifikasi Admin')
                                    ->boolean(),
                                Infolists\Components\TextEntry::make('admin_verified_at')
                                    ->label('Waktu Verifikasi')
                                    ->dateTime('d M Y, H:i')
                                    ->placeholder('Belum diverifikasi'),
                                Infolists\Components\TextEntry::make('adminVerifier.name')
                                    ->label('Diverifikasi Oleh')
                                    ->placeholder('-'),
                                Infolists\Components\IconEntry::make('needs_tax_invoice')
                                    ->label('Faktur Pajak')
                                    ->boolean(),
                            ]),
                        Infolists\Components\ImageEntry::make('ktp_image_path')
                            ->label('Foto KTP Customer')
                            ->disk('public')
                            ->visible(fn ($record) => ! empty($record?->ktp_image_path)),
                    ]),

                Section::make('Barang yang dipesan')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Grid::make(['sm' => 2, 'xl' => 4])
                                    ->schema([
                                        Infolists\Components\TextEntry::make('name')
                                            ->label('Produk'),
                                        Infolists\Components\TextEntry::make('variant_name')
                                            ->label('Varian')
                                            ->placeholder('-'),
                                        Infolists\Components\TextEntry::make('quantity')
                                            ->label('Jumlah'),
                                        Infolists\Components\TextEntry::make('line_total')
                                            ->label('Total')
                                            ->money('IDR'),
                                    ]),
                            ]),
                    ]),

                Section::make('Ringkasan pembayaran')
                    ->schema([
                        Grid::make(['sm' => 2, 'xl' => 4])
                            ->schema([
                                Infolists\Components\TextEntry::make('subtotal')
                                    ->money('IDR'),
                                Infolists\Components\TextEntry::make('shipping_cost')
                                    ->label('Ongkos Kirim')
                                    ->formatStateUsing(fn (Order $record) => $record->isDealerPickup() ? 'Gratis' : 'Rp '.number_format((float) $record->shipping_cost, 0, ',', '.')),
                                Infolists\Components\TextEntry::make('total')
                                    ->state(fn (Order $record) => $record->payableOrderTotal())
                                    ->label('Total Pesanan')
                                    ->money('IDR'),
                                Infolists\Components\TextEntry::make('payment_status')
                                    ->badge()
                                    ->color(fn (string $state): string => match ($state) {
                                        'pending' => 'warning',
                                        'paid' => 'success',
                                        'failed' => 'danger',
                                        'expired' => 'gray',
                                        default => 'gray',
                                    })
                                    ->formatStateUsing(fn (string $state): string => match ($state) {
                                        'pending' => 'Pending',
                                        'paid' => 'Paid',
                                        'failed' => 'Failed',
                                        'expired' => 'Expired',
                                        default => $state,
                                    }),
                            ]),
                    ]),

                Section::make('Dokumen Kredit Customer')
                    ->visible(fn (Order $record) => (bool) array_filter($record->creditApplication?->documents ?? []))
                    ->columns(2)
                    ->schema(collect(\App\Models\CreditApplication::DOCUMENTS)->map(
                        fn (string $label, string $slot) => Infolists\Components\TextEntry::make('document_'.$slot)
                            ->label($label)
                            ->state('Download dokumen')
                            ->visible(fn (Order $record) => ! empty($record->creditApplication?->documents[$slot]))
                            ->url(fn (Order $record) => route('admin.orders.credit.document', [
                                'order' => $record->order_no, 'slot' => $slot,
                            ])),
                    )->values()->all()),

                Section::make('Pembelian Kredit')
                    ->schema([
                        Grid::make(['sm' => 2, 'xl' => 4])
                            ->schema([
                                Infolists\Components\TextEntry::make('purchase_type')
                                    ->label('Tipe')
                                    ->badge()
                                    ->color(fn (?string $state): string => $state === Order::PURCHASE_TYPE_CREDIT ? 'purple' : 'info')
                                    ->formatStateUsing(fn (?string $state): string => $state === Order::PURCHASE_TYPE_CREDIT ? 'Kredit' : 'Tunai'),
                                Infolists\Components\TextEntry::make('creditApplication.application_no')
                                    ->label('No. Pengajuan')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('creditApplication.leasing_name')
                                    ->label('Leasing')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('creditApplication.stage')
                                    ->label('Tahap')
                                    ->badge()
                                    ->color(fn (?string $state): string => $state === 'credit_cancelled' ? 'danger' : 'info')
                                    ->formatStateUsing(fn (?string $state): string => $state ? \App\Models\CreditApplication::stageLabelStatic($state) : '-')
                                    ->placeholder('-'),
                            ]),
                        Grid::make(['sm' => 2, 'xl' => 4])
                            ->schema([
                                Infolists\Components\TextEntry::make('credit_dp_summary')
                                    ->state(fn (Order $record) => $record->creditApplication?->usesInitialQr()
                                        ? $record->creditApplication->leasing_dp_amount
                                        : $record->creditApplication?->dp_amount)
                                    ->label('DP leasing')
                                    ->money('IDR')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('creditApplication.po_number')
                                    ->label('No. PO Leasing')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('credit_dp_paid')
                                    ->label('DP Tercatat')
                                    ->state(fn (Order $record): string => $record->creditApplication?->usesInitialQr()
                                        ? 'Rp '.number_format((float) $record->creditApplication->initial_dp_amount, 0, ',', '.')
                                        : ($record->creditApplication?->dpPayment()
                                        ? 'Rp '.number_format((float) $record->creditApplication->dpPayment()->amount, 0, ',', '.')
                                        : 'Belum ada')),
                                Infolists\Components\TextEntry::make('credit_pelunasan_paid')
                                    ->label('Pelunasan Tercatat')
                                    ->state(fn (Order $record): string => $record->creditApplication?->pelunasanPayment()
                                        ? 'Rp '.number_format((float) $record->creditApplication->pelunasanPayment()->amount, 0, ',', '.')
                                        : 'Belum ada'),
                            ]),
                    ])
                    ->visible(fn ($record) => $record?->isCredit() ?? false),

                Section::make('Bukti Transfer Pelunasan')
                    ->description('Bukti transfer manual yang diunggah customer untuk pelunasan (menggantikan QRIS pelunasan).')
                    ->schema([
                        Grid::make(['md' => 3])
                            ->schema([
                                Infolists\Components\ImageEntry::make('transfer_proof_path')
                                    ->label('Bukti Transfer')
                                    ->disk('public')
                                    ->limit(30),
                                Infolists\Components\TextEntry::make('transfer_proof_at')
                                    ->label('Diunggah Pada')
                                    ->dateTime('d M Y, H:i')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('remaining_amount')
                                    ->label('Sisa Tagihan')
                                    ->money('IDR'),
                                Infolists\Components\TextEntry::make('transfer_verified_at')
                                    ->label('Status Verifikasi')
                                    ->state(fn (Order $record): string => $record->isPelunasanVerified()
                                        ? 'Lunas - diverifikasi '.$record->transfer_verified_at->format('d M Y, H:i')
                                        : 'Menunggu verifikasi admin')
                                    ->badge()
                                    ->color(fn (Order $record): string => $record->isPelunasanVerified() ? 'success' : 'warning'),
                                Infolists\Components\TextEntry::make('transferVerifier.name')
                                    ->label('Diverifikasi Oleh')
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->visible(fn ($record) => $record?->hasTransferProof() ?? false),

                Section::make('Informasi inden')
                    ->schema([
                        Infolists\Components\TextEntry::make('indent_status')
                            ->label('Indent Status')
                            ->badge()
                            ->color(fn (?string $state): string => match ($state) {
                                'waiting_stock' => 'warning',
                                'ready_for_delivery' => 'info',
                                'waiting_payment' => 'orange',
                                'paid_full' => 'success',
                                default => 'gray',
                            })
                            ->formatStateUsing(fn (?string $state): string => $state ? Order::indentStatusLabelStatic($state) : '-'),
                        Infolists\Components\TextEntry::make('dp_amount')
                            ->label('DP (50%)')
                            ->money('IDR'),
                        Infolists\Components\TextEntry::make('remaining_amount')
                            ->label('Remaining')
                            ->money('IDR'),
                    ])
                    ->visible(fn ($record) => $record?->is_indent ?? false),

                Section::make('Alamat Pengiriman')
                    ->schema([
                        Infolists\Components\TextEntry::make('address_snapshot.recipient_name')
                            ->label('Penerima'),
                        Infolists\Components\TextEntry::make('address_snapshot.phone')
                            ->label('Telepon'),
                        Infolists\Components\TextEntry::make('full_address')
                            ->label('Alamat')
                            ->getStateUsing(fn (Order $record) => collect([
                                $record->address_snapshot['address_line1'] ?? '',
                                $record->address_snapshot['address_line2'] ?? '',
                                $record->address_snapshot['city'] ?? '',
                                $record->address_snapshot['province'] ?? '',
                                $record->address_snapshot['postal_code'] ?? '',
                            ])->filter()->implode(', '))
                            ->columnSpanFull(),
                    ])
                    ->visible(fn (Order $record) => ! $record->isDealerPickup()),
                Section::make('Info Kurir')
                    ->schema([
                        Grid::make(['md' => 3])
                            ->schema([
                                Infolists\Components\TextEntry::make('courier_name')
                                    ->label('Kurir')
                                    ->getStateUsing(fn (Order $record) => collect([
                                        strtoupper($record->shipping_snapshot['courier'] ?? ''),
                                        strtoupper($record->shipping_snapshot['service'] ?? ''),
                                    ])->filter()->implode(' - ') ?: '-')
                                    ->visible(fn (Order $record) => ! empty($record->shipping_snapshot)),
                                Infolists\Components\TextEntry::make('shipping_receipt')
                                    ->label('No Resi')
                                    ->placeholder('-'),
                                Infolists\Components\TextEntry::make('shipped_at')
                                    ->label('Waktu Kirim')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),
                            ]),
                    ])
                    ->visible(fn (Order $record) => ! $record->isDealerPickup()),

                Section::make('Informasi Pengambilan')
                    ->schema([
                        Infolists\Components\TextEntry::make('shipping_type')
                            ->label('Metode')
                            ->badge()
                            ->color('success')
                            ->formatStateUsing(fn () => 'Ambil di Dealer'),
                        Infolists\Components\TextEntry::make('shipping_cost')
                            ->label('Biaya Kirim')
                            ->formatStateUsing(fn () => 'Gratis'),
                    ])
                    ->visible(fn (Order $record) => $record->isDealerPickup()),

            ])
            ->columns(1);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
        ];
    }
}
