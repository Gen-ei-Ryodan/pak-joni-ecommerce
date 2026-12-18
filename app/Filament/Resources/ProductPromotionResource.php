<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\ProductPromotionResource\Pages;
use App\Models\Item;
use App\Models\Part;
use App\Models\ProductPromotion;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use UnitEnum;

class ProductPromotionResource extends Resource
{
    use HasModulePermissions;

    protected static string $permissionModule = 'vouchers';
    protected static ?string $model = ProductPromotion::class;
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-tag';
    protected static ?string $navigationLabel = 'Promo Produk';
    protected static ?string $modelLabel = 'Promo Produk';
    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            Select::make('product_type')->label('Jenis produk')->options(['item' => 'Kendaraan / produk', 'part' => 'Sparepart'])
                ->required()->live()->afterStateUpdated(fn ($set) => $set('product_id', null)),
            Select::make('product_id')->label('Produk')->required()->exists(fn ($get) => $get('product_type') === 'part' ? Part::class : Item::class, 'id')->searchable()
                ->options(fn ($get) => $get('product_type') === 'part'
                    ? Part::orderBy('name')->pluck('name', 'id')
                    : Item::orderBy('name')->pluck('name', 'id')),
            Select::make('discount_type')->label('Jenis potongan')->options(['fixed' => 'Nominal (Rp)', 'percent' => 'Persentase (%)'])->required()->live(),
            TextInput::make('discount_value')->label('Nilai potongan')->numeric()->required()->minValue(0.01)
                ->maxValue(fn ($get) => $get('discount_type') === 'percent' ? 100 : 999999999999),
            DatePicker::make('starts_on')->label('Tanggal mulai')->required(),
            DatePicker::make('ends_on')->label('Tanggal berakhir (inklusif, WIB)')->required()->afterOrEqual('starts_on'),
            Toggle::make('is_active')->label('Aktif')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            Tables\Columns\TextColumn::make('product_id')->label('Produk')->formatStateUsing(fn ($state, ProductPromotion $record) =>
                ($record->product_type === 'part' ? Part::find($state)?->name : Item::find($state)?->name) ?? 'Produk tidak tersedia')->searchable(false),
            Tables\Columns\TextColumn::make('discount_type')->label('Jenis')->formatStateUsing(fn ($state) => $state === 'percent' ? 'Persentase (%)' : 'Nominal (Rp)'),
            Tables\Columns\TextColumn::make('discount_value')->label('Potongan'),
            Tables\Columns\TextColumn::make('starts_on')->label('Mulai')->date('d/m/Y'),
            Tables\Columns\TextColumn::make('ends_on')->label('Berakhir')->date('d/m/Y'),
            Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
        ])->actions([Actions\EditAction::make(), Actions\DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListProductPromotions::route('/'), 'create' => Pages\CreateProductPromotion::route('/create'), 'edit' => Pages\EditProductPromotion::route('/{record}/edit')];
    }
}
