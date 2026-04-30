<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ClientController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $clients = Client::with('user')
            ->when($request->search, fn($q) => $q->where('facility_name', 'like', "%{$request->search}%"))
            ->when($request->region, fn($q) => $q->where('region', $request->region))
            ->paginate(20);

        return response()->json($clients);
    }

    public function show(Client $client): JsonResponse
    {
        return response()->json($client->load('user', 'units'));
    }

    public function update(Request $request, Client $client): JsonResponse
    {
        $request->validate([
            'facility_name' => 'sometimes|string|max:255',
            'region' => 'sometimes|string',
            'city' => 'sometimes|string',
            'district' => 'sometimes|string',
            'address' => 'sometimes|string',
            'whatsapp_number' => 'sometimes|string|max:20',
            'services' => 'sometimes|array',
        ]);

        $client->update($request->only([
            'facility_name', 'region', 'city', 'district', 'address',
            'whatsapp_number', 'services',
        ]));

        return response()->json($client->fresh());
    }

    public function destroy(Client $client): JsonResponse
    {
        $client->user()->delete();

        return response()->json(['message' => 'تم حذف العميل بنجاح.']);
    }

    public function myProfile(Request $request): JsonResponse
    {
        $client = $request->user()->client;
        if (! $client) return response()->json(['message' => 'لا يوجد ملف منشأة.'], 404);
        return response()->json($client);
    }

    public function updateMyProfile(Request $request): JsonResponse
    {
        $client = $request->user()->client;
        if (! $client) return response()->json(['message' => 'لا يوجد ملف منشأة.'], 404);

        $request->validate([
            'facility_name'   => 'sometimes|string|max:255',
            'region'          => 'sometimes|string',
            'city'            => 'sometimes|string',
            'district'        => 'sometimes|string',
            'address'         => 'sometimes|string',
            'whatsapp_number' => 'sometimes|string|max:20',
        ]);

        $client->update($request->only([
            'facility_name', 'region', 'city', 'district', 'address', 'whatsapp_number',
        ]));

        return response()->json($client->fresh());
    }

    public function toggleActive(Client $client): JsonResponse
    {
        $user = $client->user;
        $user->is_active = ! $user->is_active;
        $user->save();

        return response()->json([
            'message' => $user->is_active ? 'تم تفعيل الحساب.' : 'تم إيقاف الحساب.',
            'is_active' => $user->is_active,
        ]);
    }
}
