<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ \App\Models\Setting::appName() }} | @yield('title','Dashboard') </title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    
    <link rel="icon" type="image/png" href="{{ \URL::to('/') }}/mini_logo.png">
    

    

    @include('layouts.css')
    <style>
        .notification-note-content {
            min-width: 0;
            white-space: normal;
        }

        .notification-count-badge {
            min-width: 20px;
            padding: 3px 5px;
            font-size: 12px;
            font-weight: 700;
            line-height: 1;
            text-align: center;
        }
    </style>
</head>

<body class="hold-transition sidebar-mini layout-fixed">
    <div class="wrapper">

        <!-- Preloader -->
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="{{\URL::to('/')}}/dist/img/AdminLTELogo.png" alt="AdminLTELogo" height="60"
                width="60">
        </div>

        <!-- Navbar -->
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <!-- Left navbar links -->
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i
                            class="fas fa-bars"></i></a>
                </li>
                @auth
                    @if (\App\Support\ProyekAktif::isSuperadminGlobal())
                        @include('layouts.pilih_proyek')
                    @endif
                @endauth
                
            </ul>

            <!-- Right navbar links -->
            <ul class="navbar-nav ml-auto">
                <!-- Navbar Search -->
                <li class="nav-item">
                    <a class="nav-link" data-widget="navbar-search" href="#" role="button">
                        <i class="fas fa-search"></i>
                    </a>
                    <div class="navbar-search-block">
                        <form class="form-inline">
                            <div class="input-group input-group-sm">
                                <input class="form-control form-control-navbar" type="search" placeholder="Search"
                                    aria-label="Search">
                                <div class="input-group-append">
                                    <button class="btn btn-navbar" type="submit">
                                        <i class="fas fa-search"></i>
                                    </button>
                                    <button class="btn btn-navbar" type="button" data-widget="navbar-search">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </li>

                <!-- Messages Dropdown Menu -->
                
                <!-- Notifications Dropdown Menu -->
                @auth
                    @php
                        $noteNotificationQuery = auth()->user()->notifications()
                            ->where('type', \App\Notifications\SchoolVerificationNoteNotification::class);
                        $unreadNoteNotifications = (clone $noteNotificationQuery)
                            ->whereNull('read_at')
                            ->latest()
                            ->get();
                        $notificationOrderIds = $unreadNoteNotifications
                            ->pluck('data.customer_order_id')
                            ->filter()
                            ->unique();
                        $notificationOrders = \App\Models\CustomerOrder::query()
                            ->with('customer')
                            ->whereIn('id', $notificationOrderIds)
                            ->get()
                            ->keyBy('id');
                        $groupedNoteNotifications = $unreadNoteNotifications
                            ->groupBy(function ($notification) use ($notificationOrders) {
                                $orderId = $notification->data['customer_order_id'] ?? null;
                                $customerId = $notification->data['customer_id']
                                    ?? optional($notificationOrders->get($orderId))->customer_id;

                                return $customerId ? 'customer:'.$customerId : 'order:'.$orderId;
                            })
                            ->map(function ($notifications) use ($notificationOrders) {
                                $latest = $notifications->sortByDesc('created_at')->first();
                                $orderId = $latest->data['customer_order_id'] ?? null;
                                $order = $notificationOrders->get($orderId);
                                $customerId = $latest->data['customer_id'] ?? optional($order)->customer_id;

                                return [
                                    'customer_id' => $customerId,
                                    'customer_name' => $latest->data['customer_name']
                                        ?? optional(optional($order)->customer)->nama_customer
                                        ?? optional($order)->nama_customer
                                        ?? 'Sekolah tidak tersedia',
                                    'count' => $notifications->count(),
                                    'latest' => $latest,
                                ];
                            })
                            ->sortByDesc(fn ($group) => optional($group['latest']->created_at)->timestamp);
                        $unreadSchoolNotificationCount = $groupedNoteNotifications->count();
                        $headerNotificationGroups = $groupedNoteNotifications->take(10);
                    @endphp
                    <li class="nav-item dropdown">
                        <a class="nav-link" data-toggle="dropdown" href="#" aria-label="Notifikasi catatan">
                            <i class="far fa-bell"></i>
                            @if($unreadSchoolNotificationCount > 0)
                                <span class="badge badge-danger navbar-badge notification-count-badge">
                                    {{ $unreadSchoolNotificationCount > 99 ? '99+' : $unreadSchoolNotificationCount }}
                                </span>
                            @endif
                        </a>
                        <div class="dropdown-menu dropdown-menu-lg dropdown-menu-right">
                            <span class="dropdown-item dropdown-header">
                                {{ $unreadSchoolNotificationCount }} sekolah memiliki catatan baru
                            </span>
                            <div class="dropdown-divider"></div>

                            @forelse($headerNotificationGroups as $group)
                                @php
                                    $latestNotification = $group['latest'];
                                    $groupUrl = $group['customer_id']
                                        ? route('verification_notifications.index', [
                                            'school_id' => $group['customer_id'],
                                            'status' => 'unread',
                                            'view' => 'detail',
                                        ])
                                        : ($latestNotification->data['url'] ?? route('verification_notifications.index'));
                                @endphp
                                <a href="{{ $groupUrl }}" class="dropdown-item bg-light">
                                    <div class="d-flex align-items-start">
                                        <i class="fas fa-school text-primary mr-2 mt-1"></i>
                                        <div class="notification-note-content">
                                            <div class="text-sm font-weight-bold">
                                                {{ $group['customer_name'] }}
                                            </div>
                                            <div class="text-xs text-danger font-weight-bold">
                                                {{ $group['count'] }} catatan belum dibaca
                                            </div>
                                            <div class="text-xs text-muted text-truncate">
                                                Terbaru: {{ $latestNotification->data['order_number'] ?? '-' }}
                                                — {{ $latestNotification->data['author_name'] ?? 'Pengguna' }}
                                            </div>
                                            <div class="text-xs text-muted mt-1">
                                                <i class="far fa-clock mr-1"></i>
                                                {{ optional($latestNotification->created_at)->diffForHumans() }}
                                            </div>
                                        </div>
                                    </div>
                                </a>
                                <div class="dropdown-divider"></div>
                            @empty
                                <span class="dropdown-item text-center text-muted">
                                    Belum ada notifikasi catatan.
                                </span>
                                <div class="dropdown-divider"></div>
                            @endforelse

                            <a href="{{ route('verification_notifications.index') }}" class="dropdown-item dropdown-footer">
                                Lihat Semua Notifikasi
                            </a>
                        </div>
                    </li>
                @endauth
                <li class="nav-item">
                    <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                        <i class="fas fa-expand-arrows-alt"></i>
                    </a>
                </li>
                
            </ul>
        </nav>
        <!-- /.navbar -->

        <!-- Main Sidebar Container -->
        @include('layouts.menu')

        <!-- Content Wrapper. Contains page content -->
        @yield('content')
        <!-- /.content-wrapper -->
        <footer class="main-footer">
            <strong>Copyright &copy; {{ date('Y') }} {{ \App\Models\Setting::companyName() }}.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> 1.0.0
            </div>
        </footer>

        <!-- Control Sidebar -->
        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
        <!-- /.control-sidebar -->
    </div>
    <!-- ./wrapper -->

    @include('layouts.js')
</body>

</html>
