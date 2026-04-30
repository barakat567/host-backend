<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Order::with('unit', 'client.user', 'employee.user', 'items');

        match ($user->role) {
            'client' => $query->where('client_id', $user->client->id),
            'employee' => $query->where('employee_id', $user->employee->id),
            default => null,
        };

        $orders = $query
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->when($request->type, fn($q) => $q->where('type', $request->type))
            ->when($request->unit_id, fn($q) => $q->where('unit_id', $request->unit_id))
            ->latest()
            ->paginate(20);

        return response()->json($orders);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'unit_id' => 'required|exists:units,id',
            'type' => 'required|in:food,laundry,pharmacy,market,cleaning,maintenance,other',
            'description' => 'nullable|string',
            'guest_name' => 'nullable|string',
            'guest_mobile' => 'nullable|string|max:20',
            'items' => 'nullable|array',
            'items.*.name' => 'required_with:items|string',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
        ]);

        $user = $request->user();
        $unit = \App\Models\Unit::findOrFail($request->unit_id);

        $clientId = ($user && $user->isClient()) ? $user->client->id : $unit->client_id;

        $order = Order::create([
            'client_id' => $clientId,
            'unit_id' => $request->unit_id,
            'type' => $request->type,
            'status' => 'pending',
            'description' => $request->description,
            'guest_name' => $request->guest_name ?? $unit->guest_name,
            'guest_mobile' => $request->guest_mobile ?? $unit->guest_mobile,
        ]);

        if ($request->has('items')) {
            foreach ($request->items as $item) {
                $order->items()->create([
                    'name' => $item['name'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'notes' => $item['notes'] ?? null,
                ]);
            }
            $order->recalculateTotal();
        }

        return response()->json($order->load('items', 'unit'), 201);
    }

    public function show(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);

        return response()->json($order->load('unit', 'client.user', 'employee.user', 'items', 'invoice'));
    }

    public function updateStatus(Request $request, Order $order): JsonResponse
    {
        $request->validate([
            'status' => 'required|in:pending,assigned,in_progress,completed,cancelled',
            'notes' => 'nullable|string',
            'employee_id' => 'sometimes|exists:employees,id',
        ]);

        $data = ['status' => $request->status, 'notes' => $request->notes];

        if ($request->status === 'assigned') {
            $data['assigned_at'] = now();
            if ($request->employee_id) {
                $data['employee_id'] = $request->employee_id;
            }
        }

        if ($request->status === 'completed') {
            $data['completed_at'] = now();
            $this->generateInvoice($order);
        }

        $order->update($data);

        return response()->json($order->fresh()->load('items', 'invoice'));
    }

    public function destroy(Request $request, Order $order): JsonResponse
    {
        $this->authorizeOrder($request, $order);

        if (in_array($order->status, ['in_progress', 'completed'])) {
            return response()->json(['message' => 'لا يمكن حذف طلب جاري أو مكتمل.'], 422);
        }

        $order->delete();

        return response()->json(['message' => 'تم حذف الطلب.']);
    }

    private function authorizeOrder(Request $request, Order $order): void
    {
        $user = $request->user();

        if ($user->isClient() && $order->client_id !== $user->client->id) {
            abort(403);
        }

        if ($user->isEmployee() && $order->employee_id !== $user->employee->id) {
            abort(403);
        }
    }

    private function generateInvoice(Order $order): void
    {
        if ($order->invoice) {
            return;
        }

        $subtotal = $order->total_amount;
        $tax = round($subtotal * 0.15, 2);

        Invoice::create([
            'order_id' => $order->id,
            'subtotal' => $subtotal,
            'tax' => $tax,
            'total' => $subtotal + $tax,
            'status' => 'issued',
            'issued_at' => now(),
        ]);
    }
}
