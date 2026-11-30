<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\User;
use App\Notifications\SchoolVerificationNoteNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class SchoolVerificationNotificationController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'permission:view.verifikasi_sekolah']);
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $groupBySchool = $user->customer_id === null
            && $request->input('view', 'group') !== 'detail';
        $baseQuery = $user->notifications()
            ->where('type', SchoolVerificationNoteNotification::class);

        $totalNotifications = (clone $baseQuery)->count();
        $unreadNotifications = (clone $baseQuery)->whereNull('read_at')->count();
        $schools = $user->customer_id === null
            ? $this->notificationSchools(clone $baseQuery)
            : collect();

        $query = clone $baseQuery;
        $this->applyCommonFilters($query, $request, $user);

        $perPage = (int) $request->input('per_page', 20);
        if (! in_array($perPage, [10, 20, 50, 100], true)) {
            $perPage = 20;
        }

        if ($groupBySchool) {
            $notificationGroups = $query
                ->reorder() // buang ORDER BY created_at bawaan dari relasi notifications(),
                            // karena bertabrakan dengan GROUP BY di bawah sql_mode=only_full_group_by
                ->select('data->customer_id as customer_id')
                ->selectRaw('COUNT(*) as total_count')
                ->selectRaw('SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count')
                ->selectRaw('MAX(created_at) as latest_at')
                ->groupBy('data->customer_id')
                ->when(
                    $request->input('status') === 'unread',
                    fn ($query) => $query->havingRaw('SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) > 0')
                )
                ->when(
                    $request->input('status') === 'read',
                    fn ($query) => $query->havingRaw('SUM(CASE WHEN read_at IS NOT NULL THEN 1 ELSE 0 END) > 0')
                )
                ->orderByDesc('latest_at')
                ->paginate($perPage)
                ->withQueryString();

            $groupSchools = Customer::query()
                ->whereIn('id', $notificationGroups->getCollection()->pluck('customer_id')->filter())
                ->get(['id', 'nama_customer'])
                ->keyBy('id');
            $notifications = null;
            $orders = collect();
        } else {
            $this->applyStatusFilter($query, $request);

            $notifications = $query->latest()
                ->paginate($perPage)
                ->withQueryString();

            $orders = CustomerOrder::query()
                ->with('customer')
                ->whereIn('id', $notifications->getCollection()
                    ->pluck('data')
                    ->pluck('customer_order_id')
                    ->filter()
                    ->unique())
                ->get()
                ->keyBy('id');
            $notificationGroups = null;
            $groupSchools = collect();
        }

        return view('notifications.index', compact(
            'groupBySchool',
            'notificationGroups',
            'groupSchools',
            'notifications',
            'orders',
            'schools',
            'totalNotifications',
            'unreadNotifications',
        ));
    }

    protected function applyCommonFilters($query, Request $request, User $user): void
    {
        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function (Builder $query) use ($search) {
                foreach (['message', 'note_preview', 'order_number', 'author_name', 'customer_name'] as $field) {
                    $query->orWhere("data->{$field}", 'like', "%{$search}%");
                }
            });
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        if ($user->customer_id === null && $request->filled('school_id')) {
            $schoolId = (int) $request->input('school_id');
            $orderIds = CustomerOrder::query()
                ->select('id')
                ->where('customer_id', $schoolId)
                ->toBase();

            $query->where(function (Builder $query) use ($schoolId, $orderIds) {
                $query->where('data->customer_id', $schoolId)
                    ->orWhereIn('data->customer_order_id', $orderIds);
            });
        }
    }

    protected function applyStatusFilter($query, Request $request): void
    {
        if ($request->input('status') === 'unread') {
            $query->whereNull('read_at');
        } elseif ($request->input('status') === 'read') {
            $query->whereNotNull('read_at');
        }
    }

    protected function notificationSchools($notificationQuery)
    {
        $customerIds = (clone $notificationQuery)
            ->select('data->customer_id')
            ->toBase();
        $orderIds = (clone $notificationQuery)
            ->select('data->customer_order_id')
            ->toBase();
        $customerIdsFromOrders = CustomerOrder::query()
            ->select('customer_id')
            ->whereIn('id', $orderIds)
            ->toBase();

        return Customer::query()
            ->where(function (Builder $query) use ($customerIds, $customerIdsFromOrders) {
                $query->whereIn('id', $customerIds)
                    ->orWhereIn('id', $customerIdsFromOrders);
            })
            ->orderBy('nama_customer')
            ->get(['id', 'nama_customer']);
    }
}