@php
use App\Helpers\MenuHelper;
$menuItems = MenuHelper::getMenuStructure();
$appName = \App\Models\Setting::appName();
$proyekSidebar = \App\Support\ProyekAktif::proyekIdentitas();
$logoProyek = $proyekSidebar?->logoUrl();
// Tema sidebar proyek (Kelola Proyek). Kosong / mode Semua Proyek: tampilan bawaan.
$temaSidebar = $proyekSidebar?->tema_sidebar;
@endphp

@if ($cssTema = \App\Support\TemaSidebar::css($temaSidebar))
    <style>{!! $cssTema !!}</style>
@endif
<aside class="main-sidebar {{ \App\Support\TemaSidebar::kelas($temaSidebar) }} elevation-4">
    <!-- Brand Logo -->
    <a href="{{ route('dashboard') }}" class="brand-link">
        <img src="{{ $logoProyek ?: \URL::to('/') . '/logo_samaraya.png' }}" alt="Logo"
            class="brand-image img-circle elevation-3" style="opacity: .8">
        <span class="brand-text font-weight-light">{{ $appName }}</span>
    </a>

    <!-- Sidebar -->
    <div class="sidebar">
        <br>

        <!-- Sidebar Menu -->
        <nav class="mt-2">
            <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu" data-accordion="false">
                
                @foreach($menuItems as $item)
                    @php
                        // Check permission for parent menu
                        $hasPermission = false;
                        if (is_array($item['permission'])) {
                            $hasPermission = MenuHelper::canAny($item['permission']);
                        } else {
                            $hasPermission = MenuHelper::can($item['permission']);
                        }
                    @endphp

                    @if($hasPermission)
                        @if(isset($item['submenu']))
                            {{-- Menu with submenu --}}
                            @php
                                $menuTerbuka = request()->is(strtolower($item['title']).'*')
                                    || (isset($item['pola_url']) && request()->is($item['pola_url']));
                            @endphp
                            <li class="nav-item {{ $menuTerbuka ? 'menu-open' : '' }}">
                                <a href="#" class="nav-link {{ $menuTerbuka ? 'active' : '' }}">
                                    <i class="nav-icon {{ $item['icon'] }}"></i>
                                    <p>
                                        {{ $item['title'] }}
                                        <i class="right fas fa-angle-left"></i>
                                    </p>
                                </a>
                                <ul class="nav nav-treeview">
                                    @foreach($item['submenu'] as $sub)
                                        @if(MenuHelper::can($sub['permission']))
                                            <li class="nav-item">
                                                <a href="{{ route($sub['route']) }}" 
                                                   class="nav-link {{ MenuHelper::isSubmenuActive($sub['route'], request()->route()?->getName()) ? 'active' : '' }}">
                                                    <i class="far fa-circle nav-icon"></i>
                                                    <p>{{ $sub['title'] }}</p>
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @else
                            {{-- Single menu item --}}
                            <li class="nav-item">
                                <a href="{{ route($item['route']) }}" 
                                   class="nav-link {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                                    <i class="nav-icon {{ $item['icon'] }}"></i>
                                    <p>{{ $item['title'] }}</p>
                                </a>
                            </li>
                        @endif
                    @endif
                @endforeach

            </ul>
        </nav>
        <!-- /.sidebar-menu -->
    </div>
    <!-- /.sidebar -->
</aside>
