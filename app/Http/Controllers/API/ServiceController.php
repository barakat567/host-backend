<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $services = Service::when($request->type, fn($q) => $q->where('type', $request->type))
            ->when(! $request->user()?->isAdmin(), fn($q) => $q->where('is_active', true))
            ->get();

        return response()->json($services);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'type' => 'required|in:food,laundry,pharmacy,market,cleaning,maintenance,other',
            'description' => 'nullable|string',
            'base_price' => 'nullable|numeric|min:0',
        ]);

        $service = Service::create($request->all());

        return response()->json($service, 201);
    }

    public function update(Request $request, Service $service): JsonResponse
    {
        $request->validate([
            'name' => 'sometimes|string',
            'name_ar' => 'sometimes|string',
            'type' => 'sometimes|in:food,laundry,pharmacy,market,cleaning,maintenance,other',
            'description' => 'nullable|string',
            'base_price' => 'nullable|numeric|min:0',
            'is_active' => 'sometimes|boolean',
        ]);

        $service->update($request->all());

        return response()->json($service->fresh());
    }

    public function destroy(Service $service): JsonResponse
    {
        $service->delete();

        return response()->json(['message' => 'تم حذف الخدمة.']);
    }
}
