<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class UnitController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $query = Unit::with('client.user');

        if ($user->isClient()) {
            $query->where('client_id', $user->client->id);
        }

        $units = $query
            ->when($request->status, fn($q) => $q->where('status', $request->status))
            ->orderBy('unit_number')
            ->paginate(50);

        return response()->json($units);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'unit_number' => 'required|string|max:20',
            'floor' => 'nullable|string',
            'building' => 'nullable|string',
        ]);

        $user = $request->user();
        $clientId = $user->isAdmin()
            ? $request->input('client_id')
            : $user->client->id;

        $unit = Unit::create([
            'client_id' => $clientId,
            'unit_number' => $request->unit_number,
            'floor' => $request->floor,
            'building' => $request->building,
            'status' => 'available',
        ]);

        $unit->client->increment('units_count');

        return response()->json($unit, 201);
    }

    public function show(Request $request, Unit $unit): JsonResponse
    {
        // Guest route — no auth needed, just return unit info
        if ($request->user()) {
            $this->authorizeUnit($request, $unit);
        }

        return response()->json($unit->load('client'));
    }

    public function activate(Request $request, Unit $unit): JsonResponse
    {
        $this->authorizeUnit($request, $unit);

        $request->validate([
            'guest_name' => 'required|string|max:255',
            'guest_mobile' => 'required|string|max:20',
            'checkout_at' => 'nullable|date',
        ]);

        $frontendUrl = config('app.frontend_url', 'http://localhost:5173');
        $whatsappLink = "{$frontendUrl}/guest/{$unit->id}";

        $unit->update([
            'status' => 'occupied',
            'guest_name' => $request->guest_name,
            'guest_mobile' => $request->guest_mobile,
            'activated_at' => now(),
            'checkout_at' => $request->checkout_at,
            'whatsapp_link' => $whatsappLink,
        ]);

        return response()->json([
            'unit' => $unit->fresh(),
            'whatsapp_link' => $whatsappLink,
            'whatsapp_message' => $this->buildWhatsAppMessage($unit, $whatsappLink),
        ]);
    }

    public function deactivate(Request $request, Unit $unit): JsonResponse
    {
        $this->authorizeUnit($request, $unit);

        $unit->update([
            'status' => 'available',
            'guest_name' => null,
            'guest_mobile' => null,
            'activated_at' => null,
            'checkout_at' => null,
            'whatsapp_link' => null,
        ]);

        return response()->json(['message' => 'تم إغلاق الوحدة بنجاح.', 'unit' => $unit->fresh()]);
    }

    public function updateGuest(Request $request, Unit $unit): JsonResponse
    {
        $this->authorizeUnit($request, $unit);

        if ($unit->status !== 'occupied') {
            return response()->json(['message' => 'الوحدة غير مشغولة.'], 422);
        }

        $request->validate([
            'guest_name'   => 'required|string|max:255',
            'guest_mobile' => 'required|string|max:20',
        ]);

        $unit->update([
            'guest_name'   => $request->guest_name,
            'guest_mobile' => $request->guest_mobile,
        ]);

        return response()->json($unit->fresh());
    }

    public function destroy(Request $request, Unit $unit): JsonResponse
    {
        $this->authorizeUnit($request, $unit);

        $unit->client->decrement('units_count');
        $unit->delete();

        return response()->json(['message' => 'تم حذف الوحدة.']);
    }

    private function authorizeUnit(Request $request, Unit $unit): void
    {
        $user = $request->user();
        if ($user->isClient() && $unit->client_id !== $user->client->id) {
            abort(403, 'غير مصرح.');
        }
    }

    private function buildWhatsAppMessage(Unit $unit, string $link): string
    {
        $facilityName = $unit->client->facility_name ?? 'المنشأة';

        return urlencode(
            "مرحباً {$unit->guest_name}،\n" .
            "أهلاً بك في {$facilityName} - وحدة {$unit->unit_number}\n" .
            "يمكنك طلب خدماتك من هنا:\n{$link}"
        );
    }
}
