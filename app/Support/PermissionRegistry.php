<?php

namespace App\Support;

class PermissionRegistry
{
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
        ];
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
                    'actions' => ['view_any', 'view', 'update', 'delete', 'export'],
                ],
                'credit_applications' => [
                    'label' => 'Credit Applications',
                    'actions' => ['view_any', 'view', 'update', 'delete', 'approve'],
                ],
                'users' => [
                    'label' => 'Users',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'Catalog' => [
                'items' => [
                    'label' => 'Items / Motors',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'brands' => [
                    'label' => 'Brands',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'part_catalogs' => [
                    'label' => 'Part Catalogs',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'price_lists' => [
                    'label' => 'Price Lists',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'vouchers' => [
                    'label' => 'Vouchers',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'Parts' => [
                'parts' => [
                    'label' => 'Parts',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'part_categories' => [
                    'label' => 'Part Categories',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'KATEGORI' => [
                'categories' => [
                    'label' => 'Categories',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'category_types' => [
                    'label' => 'Category Types',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'Banners' => [
                'banners' => [
                    'label' => 'Banners',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'promo_banners' => [
                    'label' => 'Promo Banners',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'launching_banners' => [
                    'label' => 'Launching Banners',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'activity_banners' => [
                    'label' => 'Activity Banners',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'Homepage' => [
                'why_choose_us' => [
                    'label' => 'Why Choose Us',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
            ],
            'Content' => [
                'news' => [
                    'label' => 'News',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'events' => [
                    'label' => 'Events',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'careers' => [
                    'label' => 'Careers',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'csr_articles' => [
                    'label' => 'CSR Articles',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'dealers' => [
                    'label' => 'Dealers',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'hero_videos' => [
                    'label' => 'Hero Videos',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'internal_activities' => [
                    'label' => 'Internal Activities',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'showroom_galleries' => [
                    'label' => 'Showroom Galleries',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
                ],
                'about_us' => [
                    'label' => 'About Us Page',
                    'actions' => ['view_any', 'manage'],
                ],
            ],
            'Inbox' => [
                'quotation_requests' => [
                    'label' => 'Quotation Requests',
                    'actions' => ['view_any', 'view', 'update', 'delete'],
                ],
            ],
            'Laporan' => [
                'reports' => [
                    'label' => 'Reports',
                    'actions' => ['view_any', 'export'],
                ],
            ],
            'Settings' => [
                'store_addresses' => [
                    'label' => 'Store Addresses',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete', 'manage'],
                ],
                'maps_locations' => [
                    'label' => 'Maps Locations',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete', 'manage'],
                ],
                'roles' => [
                    'label' => 'Roles & Permissions',
                    'actions' => ['view_any', 'view', 'create', 'update', 'delete'],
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
