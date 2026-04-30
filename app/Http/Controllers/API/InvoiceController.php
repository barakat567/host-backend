<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Invoice::with('order.unit', 'order.client.user');

        if ($user->isClient()) {
            $query->whereHas('order', fn($q) => $q->where('client_id', $user->client->id));
        }

        $invoices = $query
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->latest()
            ->paginate(20);

        return response()->json($invoices);
    }

    public function show(Request $request, Invoice $invoice): JsonResponse
    {
        $user = $request->user();

        if ($user->isClient() && $invoice->order->client_id !== $user->client->id) {
            abort(403);
        }

        return response()->json($invoice->load('order.unit', 'order.items', 'order.client.user'));
    }

    public function markPaid(Invoice $invoice): JsonResponse
    {
        $invoice->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return response()->json($invoice->fresh());
    }
}
