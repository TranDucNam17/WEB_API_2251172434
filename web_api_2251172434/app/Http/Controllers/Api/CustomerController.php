<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerController extends Controller
{
    // 3.1 GET /api/customers  (admin only)
    public function index()
    {
        $customers = Customer::select([
            'id','email','full_name','phone_number','address','city','postal_code',
            'is_active','role','created_at','updated_at'
        ])->get();

        return response()->json([
            'ok' => true,
            'data' => $customers,
        ]);
    }

    // 3.2 GET /api/customers/{id} (admin OR chính customer đó)
    public function show($id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin' && (int)$user->id !== (int)$id) {
            return response()->json([
                'ok' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $customer = Customer::select([
            'id','email','full_name','phone_number','address','city','postal_code',
            'is_active','role','created_at','updated_at'
        ])->findOrFail($id);

        return response()->json([
            'ok' => true,
            'data' => $customer,
        ]);
    }

    // 3.3 PUT /api/customers/{id}
    // Admin: update ai cũng được
    // Customer: chỉ update chính mình (và KHÔNG được tự nâng role)
    public function update(Request $request, $id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin' && (int)$user->id !== (int)$id) {
            return response()->json([
                'ok' => false,
                'message' => 'Forbidden',
            ], 403);
        }

        $customer = Customer::findOrFail($id);

        $rules = [
            'full_name' => 'sometimes|required|string|max:191',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'postal_code' => 'nullable|string|max:20',
            'is_active' => 'sometimes|boolean',
            'password' => 'nullable|string|min:6',
        ];

        // admin mới được sửa email + role
        if ($user->role === 'admin') {
            $rules['email'] = 'sometimes|required|email|unique:customers,email,' . $customer->id;
            $rules['role']  = 'sometimes|required|in:admin,customer';
        }

        $data = $request->validate($rules);

        if (isset($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        }

        $customer->update($data);

        return response()->json([
            'ok' => true,
            'data' => $customer->only([
                'id','email','full_name','phone_number','address','city','postal_code',
                'is_active','role','created_at','updated_at'
            ]),
        ]);
    }
}
