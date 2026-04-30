<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EmployeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $employees = Employee::with('user', 'zone')
            ->when($request->department, fn($q) => $q->where('department', $request->department))
            ->when($request->zone_id, fn($q) => $q->where('zone_id', $request->zone_id))
            ->paginate(20);

        return response()->json($employees);
    }

    public function show(Employee $employee): JsonResponse
    {
        return response()->json($employee->load('user', 'zone', 'orders'));
    }

    public function update(Request $request, Employee $employee): JsonResponse
    {
        $request->validate([
            'department' => 'sometimes|string',
            'zone_id' => 'sometimes|nullable|exists:service_zones,id',
            'nationality' => 'sometimes|string',
        ]);

        $employee->update($request->only(['department', 'zone_id', 'nationality']));

        if ($request->has('name') || $request->has('mobile')) {
            $employee->user->update($request->only(['name', 'mobile']));
        }

        return response()->json($employee->fresh()->load('user', 'zone'));
    }

    public function destroy(Employee $employee): JsonResponse
    {
        $employee->user()->delete();

        return response()->json(['message' => 'تم حذف الموظف.']);
    }

    public function availableForOrder(Request $request): JsonResponse
    {
        $employees = Employee::with('user')
            ->when($request->department, fn($q) => $q->where('department', $request->department))
            ->whereHas('user', fn($q) => $q->where('is_active', true))
            ->get();

        return response()->json($employees);
    }
}
