<?php

namespace App\Filament\Resources;


use App\Filament\Concerns\HasTypePermissions;
use App\Filament\Resources\ItemResource\Pages;
use App\Models\CategoryType;
use App\Models\Item;
use Filament\Forms;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use BackedEnum;
use UnitEnum;

class ItemResource extends Resource
{
    use HasTypePermissions;

    protected static function typePermissionMap(): array
    {
        return [
            'motor' => 'motors',
            'atv' => 'atvs',
            'sparepart' => 'parts',
        ];
    }

    protected static ?string $model = Item::class;
    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static ?string $navigationLabel = 'Item';
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    public static function getIndexUrl(array $parameters = [], bool $isAbsolute = true, ?string $panel = null, ?\Illuminate\Database\Eloquent\Model $tenant = null, bool $shouldGuessMissingParameters = false): string
    {
        $type = CategoryType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->first();

        if ($type) {
            return static::getUrl('byType', ['categoryType' => $type->id], $isAbsolute, $panel, $tenant);
        }

        return static::getUrl('byType', ['categoryType' => 0], $isAbsolute, $panel, $tenant);
    }

    public static function getNavigationItems(): array
    {
        $items = [];
        $types = CategoryType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        foreach ($types as $type) {
            if (! static::canType('view_any', $type->id)) {
                continue;
            }

            $items[] = NavigationItem::make('catalog-' . $type->id)
                ->label($type->name)
                ->group(static::getNavigationGroup())
                ->icon('heroicon-o-cube')
                ->sort($type->sort_order)
                ->url(static::getUrl('byType', ['categoryType' => $type->id]));
        }

        return $items;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('thumbnail_path')->label('Gambar')->square()->size(40)
                    ->getStateUsing(fn ($r) => $r?->thumbnail_path ? Storage::disk('public')->url($r?->thumbnail_path) : null),
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('part_number')->label('Part Number')->searchable()->sortable()->placeholder('-'),
                Tables\Columns\TextColumn::make('compatibleMotors.name')
                    ->label('Motor Kompatibel')
                    ->badge()
                    ->separator(', ')
                    ->limitList(3)
                    ->expandableLimitedList()
                    ->visible(fn ($livewire) => $livewire instanceof Pages\ListItemsByType
                        && $livewire->getCategoryType()?->slug === 'sparepart')
                    ->searchable(),
                Tables\Columns\TextColumn::make('brand.name')->label('Brand')->sortable(),
                Tables\Columns\TextColumn::make('category.name')->label('Kategori')->sortable(),
                Tables\Columns\TextColumn::make('year')->label('Tahun')->numeric()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('price')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('discount_type')->label('Diskon')->sortable()
                    ->formatStateUsing(fn ($v) => match ($v) { 'fixed' => 'Fixed', 'percent' => 'Persen', default => '-' }),
                Tables\Columns\TextColumn::make('discount_value')->label('Nilai')->sortable()
                    ->money('IDR')
                    ->formatStateUsing(fn ($v) => $v ? 'Rp '.number_format($v, 0, ',', '.') : '-'),
                Tables\Columns\TextColumn::make('discount_price')->label('Harga Akhir')->sortable()
                    ->money('IDR')
                    ->formatStateUsing(fn ($v) => $v ? 'Rp '.number_format($v, 0, ',', '.') : '-'),
                Tables\Columns\TextColumn::make('total_stock')
                    ->label('Total Stok')
                    ->numeric()
                    ->getStateUsing(fn ($record) => $record->colors->isEmpty() ? $record->stock : $record->colors->sum('stock'))
                    ->description(fn ($record) => $record->colors->count() . ' varian'),
                Tables\Columns\TextColumn::make('stock_status')->label('Status Stok')->badge()
                    ->color(fn ($s) => match ($s) { 'ready' => 'success', 'indent' => 'warning', default => 'gray' })
                    ->formatStateUsing(fn ($s) => match ($s) { 'ready' => 'Ready', 'indent' => 'Indent', default => $s }),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn ($s) => $s === 'active' ? 'success' : 'danger'),
                Tables\Columns\IconColumn::make('is_active')->boolean()->label('Active'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('brand_id')->label('Brand')
                    ->relationship('brand', 'name')->searchable()->preload(),
                Tables\Filters\SelectFilter::make('compatibleMotors')->label('Motor Kompatibel')
                    ->relationship('compatibleMotors', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->visible(fn ($livewire) => $livewire instanceof Pages\ListItemsByType
                        && $livewire->getCategoryType()?->slug === 'sparepart'),
                Tables\Filters\SelectFilter::make('category_id')->label('Kategori')
                    ->relationship('category', 'name', modifyQueryUsing: fn (\Illuminate\Database\Eloquent\Builder $query, $livewire) => $query->where('category_type_id', $livewire instanceof Pages\ListItemsByType ? $livewire->getCategoryTypeId() : 0))->searchable()->preload(),
            ])
            ->actions([
                \Filament\Actions\EditAction::make(),
                \Filament\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                \Filament\Actions\BulkActionGroup::make([\Filament\Actions\DeleteBulkAction::make()]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Forms\Components\Hidden::make('category_type_id'),

            Section::make('Data Utama')->schema([
                Forms\Components\Select::make('brand_id')
                    ->label('Brand')
                    ->relationship('brand', 'name')
                    ->searchable()->preload(),

                Forms\Components\Select::make('category_id')
                    ->label('Kategori')
                    ->options(fn ($get) => \App\Models\Category::query()
                        ->where('category_type_id', $get('category_type_id'))
                        ->pluck('name', 'id'))
                    ->searchable()
                    ->preload(),

                Forms\Components\TextInput::make('name')
                    ->required()->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn ($state, callable $set) => $set('slug', Str::slug($state))),
                Forms\Components\TextInput::make('slug')->required()->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('year')->label('Tahun')->numeric()->minValue(1900)->maxValue(2099),
                Forms\Components\Select::make('status')
                    ->options(['active' => 'Active', 'inactive' => 'Inactive'])->default('active'),
                Forms\Components\Select::make('stock_status')
                    ->label('Status Stok')
                    ->options(['ready' => 'Ready Stock', 'indent' => 'Indent'])->default('ready')->required(),

                Forms\Components\FileUpload::make('thumbnail_path')->label('Thumbnail')
                    ->image()->imageEditor()->disk('public')->directory('items/thumbnails')->maxSize(5120),

                Forms\Components\Textarea::make('short_description')->maxLength(500)->columnSpanFull(),

                Forms\Components\RichEditor::make('description')
                    ->columnSpanFull()
                    ->disableToolbarButtons(['link', 'blockquote', 'codeBlock', 'bulletList', 'orderedList', 'table', 'attachFiles'])
                    ->visible(fn ($get) => $get('category_type_id') != \App\Models\CategoryType::where('slug', 'motor')->first()?->id),

                Forms\Components\FileUpload::make('document_path')
                    ->label('Upload Brosur')
                    ->disk('public')
                    ->directory('items/documents')
                    ->maxSize(10240)
                    ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->columnSpanFull()
                    ->visible(fn ($get) => $get('category_type_id') == \App\Models\CategoryType::where('slug', 'motor')->first()?->id),
            ])->columns(2),

            Section::make('Data Sparepart')
                ->description('Khusus untuk item bertipe sparepart: nomor part, katalog PDF, dan motor yang kompatibel.')
                ->visible(fn ($get) => $get('category_type_id') == \App\Models\CategoryType::where('slug', 'sparepart')->first()?->id)
                ->schema([
                    Forms\Components\TextInput::make('part_number')
                        ->label('Part Number')
                        ->helperText('Nomor part sesuai katalog pabrikan.')
                        ->maxLength(64),
                    Forms\Components\FileUpload::make('catalog_pdf_path')
                        ->label('Katalog Part (PDF)')
                        ->helperText('PDF katalog part, maks 10 MB. Ditampilkan pada halaman detail sparepart.')
                        ->acceptedFileTypes(['application/pdf'])
                        ->disk('public')
                        ->directory('items/catalogs')
                        ->maxSize(10240),
                    Forms\Components\Select::make('compatibleMotors')
                        ->label('Motor Kompatibel')
                        ->helperText('Pilih motor yang cocok dengan sparepart ini.')
                        ->relationship('compatibleMotors', 'name')
                        ->searchable()
                        ->preload()
                        ->multiple()
                        ->columnSpanFull(),
                ])->columns(2),

            Section::make('Harga')->schema([
                Forms\Components\TextInput::make('price')
                    ->label('Harga')
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0)
                    ->step(0.01)
                    ->default(fn ($record) => $record?->price ?? 0)
                    ->helperText('Harga dasar produk. Harga akhir otomatis dihitung dari diskon bila diisi.'),

                Forms\Components\Select::make('discount_type')
                    ->label('Tipe Diskon')
                    ->options(['fixed' => 'Fixed (Rp)', 'percent' => 'Persentase (%)'])
                    ->native(false)
                    ->visible(fn ($get) => $get('category_type_id') == \App\Models\CategoryType::where('slug', 'sparepart')->first()?->id),

                Forms\Components\TextInput::make('discount_value')->label('Nilai Diskon')
                    ->numeric()->prefix('Rp')
                    ->nullable()
                    ->rule('required_if:discount_type,fixed')
                    ->visible(fn ($get) => $get('category_type_id') == \App\Models\CategoryType::where('slug', 'sparepart')->first()?->id),

                Forms\Components\TextInput::make('discount_price')
                    ->label('Harga Akhir')
                    ->numeric()
                    ->step(0.01)
                    ->readOnly()
                    ->default(fn ($record) => $record?->discount_price ?? $record?->price ?? 0)
                    ->visible(fn ($get) => $get('category_type_id') == \App\Models\CategoryType::where('slug', 'sparepart')->first()?->id),

                Forms\Components\Toggle::make('is_active')->label('Active')->default(true),
                Forms\Components\TextInput::make('sort_order')->numeric()->default(0),
            ])->columns(2),

            Section::make('Varian Warna')
                ->description('Jumlah stok per varian dikelola melalui aplikasi Stock Jomoto.')
                ->schema([
                    Forms\Components\Repeater::make('colors')
                        ->relationship('colors')
                        ->schema([
                            Forms\Components\TextInput::make('name')
                                ->label('Nama Warna')->required()->maxLength(255),
                            Forms\Components\ColorPicker::make('color_code')
                                ->label('Kode Warna'),
                            Forms\Components\FileUpload::make('image_path')
                                ->label('Gambar Warna')->image()->imagePreviewHeight('100')
                                ->disk('public')->directory('items/colors')->maxSize(5120),
                            Forms\Components\TextInput::make('weight')
                                ->label('Weight (gram)')->integer()->minValue(0)->default(100),
                            Forms\Components\TextInput::make('sort_order')
                                ->numeric()->default(0)->hidden(),
                        ])
                        ->columns(3)
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->collapsible()
                        ->addActionLabel('Tambah Varian Warna'),
                ])
                ->collapsible(),

            Section::make('Spesifikasi Produk')
                ->schema([
                    Forms\Components\Repeater::make('specifications')
                        ->relationship('specifications')
                        ->schema([
                            Forms\Components\Select::make('group')
                                ->label('Grup')
                                ->options([
                                    'Mesin dan Performa' => 'Mesin dan Performa',
                                    'Dimensi dan Berat' => 'Dimensi dan Berat',
                                    'Sasis' => 'Sasis',
                                    'Fitur' => 'Fitur',
                                    'Umum' => 'Umum',
                                    'Mesin' => 'Mesin',
                                    'Baterai' => 'Baterai',
                                    'Performa' => 'Performa',
                                    'Lainnya' => 'Lainnya',
                                ])
                                ->default('Umum')->required(),
                            Forms\Components\TextInput::make('key')
                                ->label('Nama Spesifikasi')->required()->maxLength(255)
                                ->placeholder('Contoh: Motor Type, Battery, Range'),
                            Forms\Components\TextInput::make('value')
                                ->label('Nilai')->required()->maxLength(500)
                                ->placeholder('Contoh: BLDC Hub Motor, 72V 32Ah'),
                            Forms\Components\TextInput::make('sort_order')
                                ->numeric()->default(0)->hidden(),
                        ])
                        ->columns(3)
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->collapsible()
                        ->addActionLabel('Tambah Spesifikasi'),
                ])
                ->collapsible(),

            Section::make('Galeri Gambar')
                ->schema([
                    Forms\Components\FileUpload::make('gallery')
                        ->label('')
                        ->image()->imageEditor()->disk('public')
                        ->directory('items/gallery')->maxSize(5120)
                        ->multiple()->reorderable()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp']),
                ])
                ->collapsible(),

            Section::make('Frame 360° Produk')
                ->description('Upload banyak frame gambar yang akan diputar otomatis seperti 360° (24/36/48 frame).')
                ->schema([
                    Forms\Components\Repeater::make('images360')
                        ->relationship('images360')
                        ->schema([
                            Forms\Components\FileUpload::make('path')
                                ->label('Frame Image')->image()->imagePreviewHeight('120')
                                ->disk('public')->directory('items/360frames')->maxSize(2048)->required(),
                            Forms\Components\TextInput::make('sort_order')
                                ->numeric()->default(0)->hidden(),
                        ])
                        ->orderColumn('sort_order')
                        ->defaultItems(0)
                        ->collapsible()
                        ->addActionLabel('Tambah Frame'),
                ])
                ->collapsible()
                ->collapsed(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'byType' => Pages\ListItemsByType::route('/type/{categoryType}'),
            'create' => Pages\CreateItem::route('/create'),
            'edit' => Pages\EditItem::route('/{record}/edit'),
        ];
    }
}
