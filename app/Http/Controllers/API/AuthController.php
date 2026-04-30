<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Employee;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|string',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)
            ->orWhere('mobile', $request->email)
            ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['بيانات الدخول غير صحيحة.'],
            ]);
        }

        if (! $user->is_active) {
            return response()->json(['message' => 'الحساب موقوف. تواصل مع الإدارة.'], 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userProfile($user),
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users',
            'mobile' => 'required|string|max:20|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|in:client,employee,vendor',
            // Client fields
            'facility_name' => 'required_if:role,client|string|max:255',
            'region' => 'nullable|string',
            'city' => 'nullable|string',
            // Employee fields
            'identity_no' => 'required_if:role,employee|string|max:20',
            'nationality' => 'nullable|string',
            'department' => 'nullable|string',
            // Vendor fields
            'company_name' => 'nullable|string',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'mobile' => $request->mobile,
            'role' => $request->role,
            'password' => $request->password,
        ]);

        match ($request->role) {
            'client' => Client::create([
                'user_id' => $user->id,
                'facility_name' => $request->facility_name,
                'region' => $request->region,
                'city' => $request->city,
                'district' => $request->district,
            ]),
            'employee' => Employee::create([
                'user_id' => $user->id,
                'identity_no' => $request->identity_no,
                'nationality' => $request->nationality,
                'department' => $request->department,
            ]),
            'vendor' => Vendor::create([
                'user_id' => $user->id,
                'company_name' => $request->company_name,
            ]),
            default => null,
        };

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->userProfile($user),
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->userProfile($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'تم تسجيل الخروج بنجاح.']);
    }

    private function userProfile(User $user): array
    {
        $profile = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'mobile' => $user->mobile,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'api_key' => $user->api_key,
        ];

        if ($user->role === 'client' && $user->client) {
            $profile['client'] = $user->client;
        }

        if ($user->role === 'employee' && $user->employee) {
            $profile['employee'] = $user->employee->load('zone');
        }

        if ($user->role === 'vendor' && $user->vendor) {
            $profile['vendor'] = $user->vendor;
        }

        return $profile;
    }
}
