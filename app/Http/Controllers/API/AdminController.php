<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->isClient()) {
            $clientId = $user->client->id;
            return response()->json([
                'stats' => [
                    'total_units'       => Unit::where('client_id', $clientId)->count(),
                    'occupied_units'    => Unit::where('client_id', $clientId)->where('status', 'occupied')->count(),
                    'total_orders'      => Order::where('client_id', $clientId)->count(),
                    'pending_orders'    => Order::where('client_id', $clientId)->where('status', 'pending')->count(),
                    'completed_orders'  => Order::where('client_id', $clientId)->where('status', 'completed')->count(),
                    'total_revenue'     => Invoice::whereHas('order', fn($q) => $q->where('client_id', $clientId))->where('status', 'paid')->sum('total'),
                    'total_clients'     => null,
                    'total_employees'   => null,
                ],
                'recent_orders' => Order::with('unit')
                    ->where('client_id', $clientId)
                    ->latest()
                    ->limit(10)
                    ->get(),
            ]);
        }

        return response()->json([
            'stats' => [
                'total_clients'    => Client::count(),
                'total_employees'  => Employee::count(),
                'total_units'      => Unit::count(),
                'occupied_units'   => Unit::where('status', 'occupied')->count(),
                'total_orders'     => Order::count(),
                'pending_orders'   => Order::where('status', 'pending')->count(),
                'completed_orders' => Order::where('status', 'completed')->count(),
                'total_revenue'    => Invoice::where('status', 'paid')->sum('total'),
            ],
            'recent_orders' => Order::with('unit', 'client.user')
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function reports(Request $request): JsonResponse
    {
        $user     = $request->user();
        $isClient = $user->isClient();
        $clientId = $isClient ? $user->client->id : null;

        $invoiceJoin = function () use ($isClient, $clientId) {
            return Invoice::join('orders', 'invoices.order_id', '=', 'orders.id')
                ->when($isClient, fn($q) => $q->where('orders.client_id', $clientId));
        };

        $orderBase = function () use ($isClient, $clientId) {
            return Order::when($isClient, fn($q) => $q->where('client_id', $clientId));
        };

        $totalRevenue   = $invoiceJoin()->where('invoices.status', 'paid')->sum('invoices.total');
        $pendingRevenue = $invoiceJoin()->where('invoices.status', 'issued')->sum('invoices.total');

        $revenueByType = $invoiceJoin()
            ->where('invoices.status', 'paid')
            ->selectRaw('orders.type as type, SUM(invoices.total) as revenue')
            ->groupBy('orders.type')
            ->pluck('revenue', 'type')
            ->map(fn($v) => round((float) $v, 2))
            ->toArray();

        $revenueByMonth = [];
        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $revenue = $invoiceJoin()
                ->where('invoices.status', 'paid')
                ->whereYear('invoices.issued_at', $month->year)
                ->whereMonth('invoices.issued_at', $month->month)
                ->sum('invoices.total');
            $revenueByMonth[] = [
                'month'   => $month->format('Y-m'),
                'revenue' => (float) $revenue,
            ];
        }

        $ordersByType = $orderBase()
            ->selectRaw('type, COUNT(*) as cnt')
            ->groupBy('type')
            ->pluck('cnt', 'type')
            ->toArray();

        $ordersByStatus = $orderBase()
            ->selectRaw('status, COUNT(*) as cnt')
            ->groupBy('status')
            ->pluck('cnt', 'status')
            ->toArray();

        return response()->json([
            'total_revenue'    => (float) $totalRevenue,
            'pending_revenue'  => (float) $pendingRevenue,
            'revenue_by_type'  => $revenueByType,
            'revenue_by_month' => $revenueByMonth,
            'orders_by_type'   => $ordersByType,
            'orders_by_status' => $ordersByStatus,
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $users = User::with('client', 'employee', 'vendor')
            ->when($request->role, fn($q) => $q->where('role', $request->role))
            ->when($request->search, fn($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                    ->orWhere('email', 'like', "%{$request->search}%")
                    ->orWhere('mobile', 'like', "%{$request->search}%");
            }))
            ->paginate(20);

        return response()->json($users);
    }

    public function toggleUser(User $user): JsonResponse
    {
        $user->is_active = ! $user->is_active;
        $user->save();

        return response()->json([
            'message' => $user->is_active ? 'تم تفعيل المستخدم.' : 'تم إيقاف المستخدم.',
            'is_active' => $user->is_active,
        ]);
    }
}
