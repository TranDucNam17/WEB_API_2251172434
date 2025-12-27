<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'email' => ['required','email','max:191','unique:customers,email'],
            'password' => ['required','string','min:6'],
            'full_name' => ['required','string','max:191'],
            'phone_number' => ['nullable','string','max:30'],
            'address' => ['nullable','string','max:255'],
            'city' => ['nullable','string','max:100'],
            'postal_code' => ['nullable','string','max:20'],
        ]);

        $customer = Customer::create([
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'full_name' => $data['full_name'],
            'phone_number' => $data['phone_number'] ?? null,
            'address' => $data['address'] ?? null,
            'city' => $data['city'] ?? null,
            'postal_code' => $data['postal_code'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'ok' => true,
            'data' => $customer, // password đã hidden
        ], 201);
    }

    // POST /api/auth/login
    public function login(\App\Http\Requests\Auth\LoginRequest $req)
    {
        $credentials = $req->validated();


        if (!$token = auth('api')->attempt($credentials)) {
            return response()->json([
                'ok' => false,
                'message' => 'Invalid credentials',
            ], 401);
        }

        return response()->json([
            'ok' => true,
            'student_id' => '2251172434', // HARD CODE
            'token' => $token,
            'token_type' => 'bearer',
            'customer' => auth('api')->user(),
        ]);
    }

    public function __construct()
    {
        $this->middleware('auth:api')->except(['login','register']);
        // TUYỆT ĐỐI không gắn admin cho AuthController
    }
}