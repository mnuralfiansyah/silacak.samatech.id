<?php

namespace App\Helpers;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Auth;

class MenuHelper
{
    /**
     * Get cached user permissions for super fast access
     */
    public static function getUserPermissions()
    {
        $userId = Auth::id();

        // memo(): menu memanggil ini sekali per item, jadi cache cukup dibaca sekali per request.
        return Cache::memo()->remember("user_permissions_{$userId}", 3600, function () {
            return Auth::user()->getAllPermissions()->pluck('name')->toArray();
        });
    }

    /**
     * Check if user has permission (cached)
     */
    public static function can($permission)
    {
        if ($permission == null) {
            return true;
        }

        if (self::hasRoleAccess($permission)) {
            return true;
        }

        $permissions = self::getUserPermissions();
        return in_array($permission, $permissions) || Auth::user()->hasRole('Super Admin') || Auth::user()->hasRole('superadmin');
    }

    /**
     * Check if user can access any permission in array
     */
    public static function canAny(array $permissions)
    {
        if (Auth::user()->hasRole('Super Admin')) {
            return true;
        }

        if (Auth::user()->hasRole('superadmin')) {
            return true;
        }

        $userPermissions = self::getUserPermissions();

        foreach ($permissions as $permission) {
            if ($permission == null) {
                return true;
            }
            if (self::hasRoleAccess($permission)) {
                return true;
            }
            if (in_array($permission, $userPermissions)) {
                return true;
            }
        }

        return false;
    }

    protected static function hasRoleAccess(string $permission): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return in_array($permission, ['view.verifikasi_sekolah', 'verifikasi.verifikasi_sekolah'], true)
            && $user->isSchoolUser();
    }

    /** Tandai halaman detail resource atau turunan laporan pada menu yang tepat. */
    public static function isSubmenuActive(string $menuRoute, ?string $currentRoute): bool
    {
        if ($currentRoute === null) {
            return false;
        }

        if ($currentRoute === $menuRoute || str_starts_with($currentRoute, $menuRoute.'.')) {
            return true;
        }

        // Route *.index mewakili seluruh halaman resource (show, create, edit).
        // Route laporan tidak memakai *.index, sehingga tidak mengaktifkan semua reports.*.
        return str_ends_with($menuRoute, '.index')
            && str_starts_with($currentRoute, substr($menuRoute, 0, -6).'.');
    }

    /**
     * Get menu structure with permissions.
     */
    public static function getMenuStructure()
    {
        $menu = static::menuProyek();

        if (! \App\Support\ProyekAktif::isSuperadminGlobal()) {
            return $menu;
        }

        $kelolaProyek = [
            'title' => 'Kelola Proyek',
            'icon' => 'fas fa-layer-group',
            'route' => 'proyek.index',
            'permission' => null,
        ];

        // Mode Semua Proyek: tanpa Activity dan Master Data, karena data itu
        // selalu milik satu proyek. Pilih proyek di navbar untuk membukanya.
        if (\App\Support\ProyekAktif::modeSemuaProyek()) {
            $menu = array_values(array_filter(array_map(function ($item) {
                if (in_array($item['title'], ['Dashboard', 'Logout'], true)) {
                    return $item;
                }

                if (trim($item['title']) === 'User Management') {
                    $item['permission'] = ['view.users'];
                    $item['submenu'] = array_values(array_filter(
                        $item['submenu'],
                        fn ($sub) => $sub['route'] === 'users.index'
                    ));

                    return $item;
                }

                return null;
            }, $menu)));
        }

        array_splice($menu, count($menu) - 1, 0, [$kelolaProyek]);

        return $menu;
    }

    /**
     * Menu di dalam satu proyek, sama seperti aplikasi per branch sebelumnya.
     */
    protected static function menuProyek(): array
    {
        return [
                [
                    'title' => 'Dashboard',
                    'icon' => 'fas fa-home',
                    'route' => 'dashboard',
                    'permission' => 'view.dashboard',
                ],
                [
                    'title' => 'Activity',
                    'icon' => 'fas fa-arrow-down',
                    'permission' => ['view.customer_orders', 'view.laporan_order_sekolah', 'view.laporan_progres', 'view.verifikasi_sekolah', 'view.picking_packings', 'view.surat_jalan_customers', 'view.basts', 'view.delivery_trackings', 'view.delivery_verifications', 'view.outbound_summary','view.purchase_orders', 'view.vendor_labelings', 'view.surat_jalan_vendors', 'view.receiving_barangs', 'view.inbound_summary'],
                    'submenu' => [
                         [
                            'title' => 'Order Sekolah',
                            'icon' => 'far fa-clipboard',
                            'route' => 'customer_orders.index',
                            'permission' => 'view.customer_orders',
                        ],

                        [
                            'title' => 'Verifikasi Sekolah',
                            'icon' => 'far fa-check-circle',
                            'route' => 'verifikasi_sekolah.index',
                            'permission' => 'view.verifikasi_sekolah',
                        ],


                         [
                            'title' => 'Ekstra Order',
                            'icon' => 'far fa-clipboard',
                            'route' => 'ekstra_orders.index',
                            'permission' => 'view.ekstra_orders',
                        ],

                        [
                            'title' => 'PO Vendor',
                            'icon' => 'far fa-file-alt',
                            'route' => 'purchase_orders.index',
                            'permission' => 'view.purchase_orders',
                        ],
                        
                        [
                            'title' => 'Terima Barang',
                            'icon' => 'far fa-check-circle',
                            'route' => 'receiving_barangs.index',
                            'permission' => 'view.receiving_barangs',
                        ],

                       
                        [
                            'title' => 'Sorting Barang',
                            'icon' => 'far fa-share-square',
                            'route' => 'pengeluaran_barangs.index',
                            'permission' => 'view.pengeluaran_barangs',
                        ],
                        [
                            'title' => 'Surat Jalan Customer',
                            'icon' => 'far fa-file-alt',
                            'route' => 'surat_jalan_customers.index',
                            'permission' => 'view.surat_jalan_customers',
                        ],

                        [
                            'title' => 'Serah Terima BAST',
                            'icon' => 'far fa-file-alt',
                            'route' => 'basts.index',
                            'permission' => 'view.basts',
                        ],

                        [
                            'title' => 'Laporan Order Sekolah',
                            'icon' => 'far fa-chart-bar',
                            'route' => 'reports.customer_order',
                            'permission' => 'view.laporan_order_sekolah',
                        ],

                        [
                            'title' => 'Laporan Progres',
                            'icon' => 'far fa-chart-bar',
                            'route' => 'laporan_progres.index',
                            'permission' => 'view.laporan_progres',
                        ],

                        [
                            'title' => 'Laporan PO Vendor',
                            'icon' => 'far fa-chart-bar',
                            'route' => 'reports.purchase_order_receiving',
                            'permission' => 'view.purchase_orders',
                        ],




                    ],
                ],

                [
                    'title' => 'Laporan Sorting',
                    'icon' => 'fas fa-boxes',
                    // Menu terbuka saat membuka salah satu halamannya.
                    'pola_url' => 'reports/sorting/*',
                    'permission' => ['view.laporan_sorting_kategori', 'view.laporan_sorting_sekolah'],
                    'submenu' => [
                        [
                            'title' => 'Kategori Barang',
                            'icon' => 'fas fa-tags',
                            'route' => 'laporan_sorting.kategori',
                            'permission' => 'view.laporan_sorting_kategori',
                        ],
                        [
                            'title' => 'Sekolah',
                            'icon' => 'fas fa-school',
                            'route' => 'laporan_sorting.sekolah',
                            'permission' => 'view.laporan_sorting_sekolah',
                        ],
                    ],
                ],
        
                [
                    'title' => 'Pindah Antar Gudang',
                    'icon' => 'fas fa-exchange-alt',
                    'permission' => ['view.pengeluaran_antar_gudangs', 'view.penerimaan_antar_gudangs'],
                    'submenu' => [
                        [
                            'title' => 'Pengeluaran Antar Gudang',
                            'icon' => 'far fa-arrow-alt-circle-right',
                            'route' => 'pengeluaran_antar_gudangs.index',
                            'permission' => 'view.pengeluaran_antar_gudangs',
                        ],
                        [
                            'title' => 'Penerimaan Antar Gudang',
                            'icon' => 'far fa-arrow-alt-circle-left',
                            'route' => 'penerimaan_antar_gudangs.index',
                            'permission' => 'view.penerimaan_antar_gudangs',
                        ],
                    ],
                ],
                [
                    'title' => 'Master Data',
                    'icon' => 'fas fa-database',
                    'permission' => ['view.satuan_barangs', 'view.barangs', 'view.kurirs', 'view.vendors', 'view.ekspedisis', 'view.customers', 'view.siswas', 'view.gudangs', 'view.kotas', 'view.kecamatans'],
                    'submenu' => [
                        [
                            'title' => 'Kategori Barang',
                            'icon' => 'far fa-square',
                            'route' => 'kategori_barangs.index',
                            'permission' => 'view.kategori_barangs',
                        ],
                        [
                            'title' => 'Satuan Barang',
                            'icon' => 'fas fa-balance-scale',
                            'route' => 'satuan_barangs.index',
                            'permission' => 'view.satuan_barangs',
                        ],


                        [
                            'title' => 'Barang',
                            'icon' => 'far fa-square',
                            'route' => 'barangs.index',
                            'permission' => 'view.barangs',
                        ],
                        [
                            'title' => 'Vendor',
                            'icon' => 'far fa-building',
                            'route' => 'vendors.index',
                            'permission' => 'view.vendors',
                        ],
                        [
                            'title' => 'Ekspedisi',
                            'icon' => 'far fa-paper-plane',
                            'route' => 'ekspedisis.index',
                            'permission' => 'view.ekspedisis',
                        ],
                        [
                            'title' => 'Kurir',
                            'icon' => 'far fa-user',
                            'route' => 'kurirs.index',
                            'permission' => 'view.kurirs',
                        ],
                        [
                            'title' => 'Sekolah',
                            'icon' => 'far fa-building',
                            'route' => 'customers.index',
                            'permission' => 'view.customers',
                        ],
                        [
                            'title' => 'Siswa',
                            'icon' => 'far fa-user-circle',
                            'route' => 'siswas.index',
                            'permission' => 'view.siswas',
                        ],
                        [
                            'title' => 'Gudang',
                            'icon' => 'far fa-square',
                            'route' => 'gudangs.index',
                            'permission' => 'view.gudangs',
                        ],
                        [
                            'title' => 'Perusahaan',
                            'icon' => 'far fa-building',
                            'route' => 'perusahaan.edit',
                            'permission' => 'view.settings',
                        ],
                        [
                            'title' => 'Setting',
                            'icon' => 'far fa-circle',
                            'route' => 'settings.index',
                            'permission' => 'view.settings',
                        ],
                        [
                            'title' => 'Kota',
                            'icon' => 'far fa-dot-circle',
                            'route' => 'kotas.index',
                            'permission' => 'view.kotas',
                        ],
                        [
                            'title' => 'Kecamatan',
                            'icon' => 'far fa-circle',
                            'route' => 'kecamatans.index',
                            'permission' => 'view.kecamatans',
                        ],

                        
                    ],
                ],


                [
                    'title' => 'User Management ',
                    'icon' => 'fas fa-database',
                    'permission' => [ 'view.penyedias','view.users', 'view.roles'],
                    'submenu' => [
                        

                         [
                            'title' => 'Penyedia',
                            'icon' => 'far fa-square',
                            'route' => 'penyedias.index',
                            'permission' => 'view.penyedias',
                        ],

                         [
                            'title' => 'Role Management',
                            'icon' => 'far fa-id-badge',
                            'route' => 'roles.index',
                            'permission' => 'view.roles',
                        ],


                        [
                            'title' => 'User',
                            'icon' => 'far fa-user',
                            'route' => 'users.index',
                            'permission' => 'view.users',
                        ],
                       
                    ],
                ],



                // [
                //     'title' => 'Stock',
                //     'icon' => 'fas fa-cubes',
                //     'permission' => ['view.stock_per_barang', 'view.stock_per_qr', 'view.stock_per_gudang', 'view.stock_movement'],
                //     'submenu' => [
                //         [
                //             'title' => 'Stok per Barang',
                //             'icon' => 'far fa-list-alt',
                //             'route' => 'stock.per_barang',
                //             'permission' => 'view.stock_per_barang',
                //         ],
                //     ],
                // ],


                // [
                //     'title' => 'Stock',
                //     'icon' => 'fas fa-cubes',
                //     'permission' => ['view.stock_per_barang', 'view.stock_per_qr', 'view.stock_per_gudang', 'view.stock_movement'],
                //     'submenu' => [
                //         [
                //             'title' => 'Stok per Barang',
                //             'icon' => 'far fa-list-alt',
                //             'route' => 'stock.per_barang',
                //             'permission' => 'view.stock_per_barang',
                //         ],
                //     ],
                // ],
                [
                    'title' => 'Logout',
                    'icon' => 'fas fa-sign-out-alt',
                    'route' => 'logout',
                    'permission' => null,
                ],
            ];
    }

    /**
     * Clear user permission cache
     */
    public static function clearUserCache($userId = null)
    {
        $userId = $userId ?? Auth::id();
        Cache::forget("user_permissions_{$userId}");
        Cache::forget("menu_structure_{$userId}");
    }

    /**
     * Clear all permission caches
     */
    public static function clearAllCache()
    {
        Cache::forget('all_permissions');
        Cache::forget('all_roles');
        Cache::forget('spatie.permission.cache');

        // Clear all user-specific caches (if needed)
        // This would require tracking all user IDs
    }
}
