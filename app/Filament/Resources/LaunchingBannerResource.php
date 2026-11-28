<?php

namespace App\Filament\Resources;


use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\LaunchingBannerResource\Pages;
use App\Models\Banner;
use BackedEnum;
use Filament\Actions;
use Filament\Forms\Components\BaseFileUpload;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use League\Flysystem\UnableToCheckFileExistence;
use UnitEnum;

class LaunchingBannerResource extends Resource
{
    use HasModulePermissions;

    protected static string $permissionModule = 'launching_banners';

    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-rocket-launch';

    protected static ?string $navigationLabel = 'Launching Produk';

    protected static string|UnitEnum|null $navigationGroup = 'Banners';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'banners/launching';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('type', 'launching');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('image_path')
                    ->label('Preview')
                    ->size(140)
                    ->getStateUsing(fn (Banner $record): ?string => $record->image_path ? image_url($record->image_path) : null)
                    ->checkFileExistence(false),

                Tables\Columns\TextColumn::make('title')
                    ->label('Title')
                    ->searchable(),

                Tables\Columns\TextColumn::make('subtitle')
                    ->label('Subtitle')
                    ->limit(40),

                Tables\Columns\TextColumn::make('button_text')
                    ->label('Button')
                    ->limit(20),

                Tables\Columns\TextColumn::make('link_url')
                    ->label('Link')
                    ->limit(30),

                Tables\Columns\IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean()
                    ->trueIcon('heroicon-o-check-circle')
                    ->falseIcon('heroicon-o-x-circle')
                    ->trueColor('success')
                    ->falseColor('gray'),

                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Sort')
                    ->sortable(),
            ])
            ->filters([])
            ->actions([
                Actions\EditAction::make()
                    ->icon('heroicon-o-pencil'),
                Actions\DeleteAction::make()
                    ->icon('heroicon-o-trash'),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Title')
                    ->required()
                    ->maxLength(255),

                Forms\Components\TextInput::make('subtitle')
                    ->label('Subtitle')
                    ->maxLength(255),

                Forms\Components\FileUpload::make('image_path')
                    ->label('Banner Image')
                    ->image()
                    ->disk('public')
                    ->directory('banners')
                    ->maxSize(5120)
                    ->getUploadedFileUsing(function (BaseFileUpload $component, string $file, $storedFileNames): ?array {
                        $storage = $component->getDisk();
                        $shouldFetchFileInformation = $component->shouldFetchFileInformation();

                        if ($shouldFetchFileInformation) {
                            try {
                                if (! $storage->exists($file)) {
                                    return null;
                                }
                            } catch (UnableToCheckFileExistence $exception) {
                                return null;
                            }
                        }

                        return [
                            'name' => basename($file),
                            'size' => $shouldFetchFileInformation ? $storage->size($file) : 0,
                            'type' => $shouldFetchFileInformation ? $storage->mimeType($file) : null,
                            'url' => image_url($file),
                        ];
                    }),

                Forms\Components\TextInput::make('link_url')
                    ->label('Link URL')
                    ->url()
                    ->maxLength(255),

                Forms\Components\TextInput::make('button_text')
                    ->label('Button Text')
                    ->maxLength(255),

                Forms\Components\TextInput::make('sort_order')
                    ->label('Sort Order')
                    ->numeric()
                    ->default(0),

                Forms\Components\Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLaunchingBanners::route('/'),
            'create' => Pages\CreateLaunchingBanner::route('/create'),
            'edit' => Pages\EditLaunchingBanner::route('/{record}/edit'),
        ];
    }
}
