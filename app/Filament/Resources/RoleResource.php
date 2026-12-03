<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\HasModulePermissions;
use App\Filament\Resources\RoleResource\Pages;
use App\Models\Role;
use App\Support\PermissionRegistry;
use BackedEnum;
use Filament\Actions;
use Filament\Forms;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class RoleResource extends Resource
{
    use HasModulePermissions;

    protected static string $permissionModule = 'roles';

    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Manajemen Role & Akses';

    protected static ?string $modelLabel = 'Role';

    protected static ?string $pluralModelLabel = 'Manajemen Role & Akses';

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        $actionLabels = PermissionRegistry::actionLabels();
        $groupSections = [];

        foreach (PermissionRegistry::groupedModules() as $groupName => $modules) {
            $moduleFields = [];

            foreach ($modules as $moduleKey => $moduleConfig) {
                $options = [];
                foreach ($moduleConfig['actions'] as $action) {
                    $options["{$moduleKey}.{$action}"] = $actionLabels[$action] ?? ucfirst($action);
                }

                $moduleFields[] = Forms\Components\CheckboxList::make("permission_modules.{$moduleKey}")
                    ->label($moduleConfig['label'])
                    ->options($options)
                    ->bulkToggleable()
                    ->columns(4)
                    ->dehydrated(false)
                    ->afterStateHydrated(function (Forms\Components\CheckboxList $component, ?Role $record) use ($options): void {
                        $permissions = $record?->permissions ?? [];
                        if (! is_array($permissions)) {
                            $permissions = [];
                        }

                        $component->state(array_values(array_intersect($permissions, array_keys($options))));
                    });
            }

            $groupSections[] = Section::make($groupName)
                ->collapsible()
                ->schema($moduleFields);
        }

        return $schema
            ->columns(1)
            ->components([
            Section::make('Informasi Role')
                ->columns(2)
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nama Role')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function (?string $state, callable $set, ?string $operation): void {
                            if ($operation === 'create' && filled($state)) {
                                $set('slug', Str::slug($state));
                            }
                        }),

                    Forms\Components\TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),

                    Forms\Components\Textarea::make('description')
                        ->label('Deskripsi')
                        ->rows(3)
                        ->columnSpanFull(),

                    Forms\Components\Toggle::make('is_super_admin')
                        ->label('Super Admin (Akses Penuh ke Semua Fitur)')
                        ->hidden(fn (): bool => ! (auth()->user()?->isSuperAdmin() ?? false))
                        ->live()
                        ->default(false)
                        ->columnSpanFull(),

                    Forms\Components\Hidden::make('permissions')
                        ->dehydrateStateUsing(function ($get): array {
                            if ((bool) $get('is_super_admin')) {
                                return [];
                            }

                            $modules = $get('permission_modules') ?? [];
                            if (! is_array($modules)) {
                                return [];
                            }

                            $flat = [];
                            foreach ($modules as $selected) {
                                if (is_array($selected)) {
                                    foreach ($selected as $permission) {
                                        $flat[] = $permission;
                                    }
                                }
                            }

                            return array_values(array_unique($flat));
                        }),
                ]),

            Section::make('Hak Akses Granular')
                ->description('Pilih hak akses per modul. Tidak berlaku jika Super Admin aktif.')
                ->hidden(fn ($get): bool => (bool) $get('is_super_admin'))
                ->schema($groupSections),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Role')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable()
                    ->sortable()
                    ->copyable(),

                Tables\Columns\IconColumn::make('is_super_admin')
                    ->label('Super Admin')
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),

                Tables\Columns\TextColumn::make('users_count')
                    ->label('Jumlah User')
                    ->counts('users')
                    ->badge()
                    ->color('info')
                    ->alignCenter()
                    ->sortable(),

                Tables\Columns\TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime('d M Y, H:i')
                    ->sortable(),
            ])
            ->actions([
                Actions\EditAction::make(),
                Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Actions\BulkActionGroup::make([
                    Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
