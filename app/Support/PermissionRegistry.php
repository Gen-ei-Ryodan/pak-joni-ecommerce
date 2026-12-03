<?php

namespace App\Support;

class PermissionRegistry
{
    /**
     * Action labels for display in UI.
     *
     * @return array<string, string>
     */
    /**
     * Action labels for display in UI.
     *
     * @return array<string, string>
     */
    public static function actionLabels(): array
    {
        return [
            'view_any' => 'Lihat Daftar',
            'view' => 'Lihat Detail',
            'create' => 'Tambah',
            'update' => 'Ubah',
            'delete' => 'Hapus',
            'export' => 'Export',
            'approve' => 'Approve / Reject',
            'manage' => 'Kelola',
            'preview' => 'Preview',
            'print' => 'Cetak',
            'cancel' => 'Batalkan',
        ];
    }

    /**
     * Aksi CRUD standar: create, edit, delete.
     *
     * @return array<int, string>
     */
    private static function crud(): array
    {
        return ['create', 'update', 'delete'];
    }

    /**
     * Aksi untuk menu katalog kendaraan: create, kelola stok, edit, delete.
     *
     * @return array<int, string>
     */
    private static function catalog(): array
    {
        return ['create', 'manage', 'update', 'delete'];
    }

    /**
     * Aksi untuk menu konten: create, preview, edit, delete.
     *
     * @return array<int, string>
     */
    private static function content(): array
    {
        return ['create', 'preview', 'update', 'delete'];
    }

    /**
     * All admin modules grouped by navigation group.
     *
     * @return array<string, array<string, array{label: string, actions: array<int, string>}>>
     */
    public static function groupedModules(): array
    {
        return [
            'Sales' => [
                'orders' => [
                    'label' => 'Orders',
                    'actions' => ['export', 'update', 'delete', 'print', 'cancel'],
                ],
                'credit_applications' => [
                    'label' => 'Kredit Motor',
                    'actions' => ['view_any', 'view', 'update', 'delete', 'approve'],
                ],
                'users' => [
                    'label' => 'Manajemen Admin',
                    'actions' => ['create', 'update'],
                ],
                'customers' => [
                    'label' => 'List Customer',
                    'actions' => ['create', 'update'],
                ],
                'roles' => [
                    'label' => 'Manajemen Role & Akses',
                    'actions' => ['create', 'update', 'delete'],
                ],
            ],
            'Catalog' => [
                'motors' => [
                    'label' => 'Motor',
                    'actions' => static::catalog(),
                ],
                'atvs' => [
                    'label' => 'ATV',
                    'actions' => static::catalog(),
                ],
                'brands' => [
                    'label' => 'Brands',
                    'actions' => static::crud(),
                ],
                'part_catalogs' => [
                    'label' => 'Katalog Parts (PDF)',
                    'actions' => static::crud(),
                ],
                'price_lists' => [
                    'label' => 'Daftar Harga (PDF)',
                    'actions' => static::crud(),
                ],
                'vouchers' => [
                    'label' => 'Voucher',
                    'actions' => static::crud(),
                ],
            ],
            'Sparepart' => [
                'parts' => [
                    'label' => 'Sparepart',
                    'actions' => static::catalog(),
                ],
                'part_categories' => [
                    'label' => 'Kategori sparepart',
                    'actions' => static::crud(),
                ],
            ],
            'KATEGORI' => [
                'kategori_motor' => [
                    'label' => 'Kategori motor',
                    'actions' => static::crud(),
                ],
                'kategori_atv' => [
                    'label' => 'Kategori ATV',
                    'actions' => static::crud(),
                ],
                'category_types' => [
                    'label' => 'Category Types',
                    'actions' => static::crud(),
                ],
            ],
            'Banners' => [
                'banners' => [
                    'label' => 'Hero',
                    'actions' => static::crud(),
                ],
                'promo_banners' => [
                    'label' => 'Promo',
                    'actions' => static::crud(),
                ],
                'launching_banners' => [
                    'label' => 'Launching Produk',
                    'actions' => static::crud(),
                ],
            ],
            'Homepage' => [
                'why_choose_us' => [
                    'label' => 'Mengapa Memilih',
                    'actions' => static::crud(),
                ],
            ],
            'Content' => [
                'news' => [
                    'label' => 'News',
                    'actions' => static::content(),
                ],
                'events' => [
                    'label' => 'Events',
                    'actions' => static::content(),
                ],
                'careers' => [
                    'label' => 'Karir',
                    'actions' => static::content(),
                ],
                'internal_activities' => [
                    'label' => 'Keg. Internal',
                    'actions' => static::content(),
                ],
                'hero_videos' => [
                    'label' => 'Hero Videos',
                    'actions' => static::content(),
                ],
                'showroom_galleries' => [
                    'label' => 'Showroom',
                    'actions' => static::crud(),
                ],
                'about_us' => [
                    'label' => 'Tentang Kami',
                    'actions' => ['view_any'],
                ],
            ],
            'Laporan' => [
                'reports' => [
                    'label' => 'Laporan',
                    'actions' => ['view_any'],
                ],
            ],
            'Settings' => [
                'store_addresses' => [
                    'label' => 'Store Address',
                    'actions' => static::crud(),
                ],
            ],
        ];
    }

    /**
     * Flat map of all modules keyed by module slug.
     *
     * @return array<string, array{group: string, label: string, actions: array<int, string>}>
     */
    public static function modules(): array
    {
        $modules = [];
        foreach (static::groupedModules() as $group => $items) {
            foreach ($items as $key => $config) {
                $modules[$key] = [
                    'group' => $group,
                    'label' => $config['label'],
                    'actions' => $config['actions'],
                ];
            }
        }

        return $modules;
    }

    /**
     * Build a canonical permission string.
     */
    public static function permissionKey(string $module, string $action): string
    {
        return "{$module}.{$action}";
    }

    /**
     * Flat list of every permission key across all modules.
     *
     * @return array<int, string>
     */
    public static function allPermissions(): array
    {
        $permissions = [];
        foreach (static::modules() as $module => $config) {
            foreach ($config['actions'] as $action) {
                $permissions[] = static::permissionKey($module, $action);
            }
        }

        return $permissions;
    }
}
