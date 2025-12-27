<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    // 5.6 (admin) GET /api/orders?status=pending
    public function adminIndex(Request $request)
    {
        $request->validate([
            'status' => 'nullable|in:pending,confirmed,processing,shipped,delivered,cancelled',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $page = (int)($request->query('page', 1));
        $limit = (int)($request->query('limit', 10));

        $q = Order::with('items.product','customer')->orderBy('id','desc');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $p = $q->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'meta' => [
                'page' => $p->currentPage(),
                'limit' => $p->perPage(),
                'total' => $p->total(),
                'last_page' => $p->lastPage(),
            ],
            'data' => $p->items(),
        ]);
    }


    // 5.2 GET /api/orders/:id (auth) include items + product
    public function show($id)
    {
        $order = Order::with('items.product','customer')->findOrFail($id);
        $user = auth('api')->user();

        if ($user->role !== 'admin' && (int)$order->customer_id !== (int)$user->id) {
            return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
        }

        return response()->json(['ok' => true, 'data' => $order]);
    }

    // 5.3 GET /api/customers/:id/orders (auth) pagination + filter status
    public function byCustomer(Request $request, $id)
    {
        $user = auth('api')->user();

        if ($user->role !== 'admin' && (int)$user->id !== (int)$id) {
            return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
        }

        $request->validate([
            'status' => 'nullable|in:pending,confirmed,processing,shipped,delivered,cancelled',
            'page' => 'nullable|integer|min:1',
            'limit' => 'nullable|integer|min:1|max:100',
        ]);

        $page = (int)($request->query('page', 1));
        $limit = (int)($request->query('limit', 10));

        $q = Order::with('items.product')
            ->where('customer_id', $id)
            ->orderBy('id','desc');

        if ($request->filled('status')) {
            $q->where('status', $request->query('status'));
        }

        $p = $q->paginate($limit, ['*'], 'page', $page);

        return response()->json([
            'ok' => true,
            'meta' => [
                'page' => $p->currentPage(),
                'limit' => $p->perPage(),
                'total' => $p->total(),
                'last_page' => $p->lastPage(),
            ],
            'data' => $p->items(),
        ]);
    }

    // 5.5 POST /api/orders/:id/pay
    public function pay(Request $request, $id)
    {
        $user = auth('api')->user();

        $data = $request->validate([
            'payment_method' => 'required|in:cash,card,bank_transfer',
            // giả lập validate card: yêu cầu thêm 2 field nếu dùng card
            'card_number' => 'nullable|string',
            'card_cvv' => 'nullable|string',
        ]);

        $order = Order::with('items.product')->findOrFail($id);

        if ($user->role !== 'admin' && (int)$order->customer_id !== (int)$user->id) {
            return response()->json(['ok' => false, 'message' => 'Forbidden'], 403);
        }

        if ($order->payment_status === 'paid') {
            return response()->json(['ok' => false, 'message' => 'Already paid'], 400);
        }

        // giả lập validate nếu card
        if ($data['payment_method'] === 'card') {
            if (empty($data['card_number']) || empty($data['card_cvv'])) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Card validation failed (missing card_number/card_cvv)',
                ], 422);
            }
        }

        $order->payment_method = $data['payment_method'];
        $order->payment_status = 'paid';
        $order->save();

        return response()->json(['ok' => true, 'data' => $order]);
    }

    // POST /api/orders
    public function store(\App\Http\Requests\Order\CreateOrderRequest $req)
    {
        $customer = auth('api')->user();
        $data = $req->validated();

        return DB::transaction(function () use ($customer, $data) {
            $productIds = collect($data['items'])->pluck('product_id')->unique()->values();
            $products = Product::whereIn('id', $productIds)->lockForUpdate()->get()->keyBy('id');

            foreach ($data['items'] as $it) {
                $p = $products[$it['product_id']] ?? null;
                if (!$p) abort(404, "Product not found: {$it['product_id']}");
                if ($p->stock < $it['quantity']) {
                    return response()->json([
                        'ok' => false,
                        'message' => "Not enough stock for product {$p->id}",
                    ], 400);
                }
            }

            $subtotal = 0;
            foreach ($data['items'] as $it) {
                $p = $products[$it['product_id']];
                $subtotal += $p->price * $it['quantity'];
            }

            $shippingFee = 30000;
            $total = $subtotal + $shippingFee;

            $today = now()->format('Ymd');
            $countToday = Order::whereDate('created_at', now()->toDateString())->count() + 1;
            $orderNumber = "ORD-{$today}-" . str_pad((string)$countToday, 3, '0', STR_PAD_LEFT);

            $order = Order::create([
                'customer_id' => $customer->id,
                'order_number' => $orderNumber,
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'order_date' => now(),
                'shipping_address' => $data['shipping_address'],
                'status' => 'pending',
                'payment_method' => $data['payment_method'] ?? null,
                'payment_status' => 'pending',
            ]);

            foreach ($data['items'] as $it) {
                $p = $products[$it['product_id']];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $p->id,
                    'quantity' => $it['quantity'],
                    'price' => $p->price,
                ]);

                $p->decrement('stock', $it['quantity']);
            }

            return response()->json([
                'ok' => true,
                'data' => $order->load(['items.product']),
            ], 201);
        });
    }

    // PUT /api/orders/{id}/status
    public function updateStatus(\App\Http\Requests\Order\UpdateStatusRequest $req, $id)
    {
        $user = auth('api')->user();
        $status = $req->validated()['status'];

        return DB::transaction(function () use ($user, $status, $id) {
            $order = Order::with('items')->lockForUpdate()->findOrFail($id);

            $isAdmin = ($user->role ?? '') === 'admin';
            $isOwner = $order->customer_id == $user->id;

            if (!$isAdmin) {
                if (!$isOwner) return response()->json(['ok'=>false,'message'=>'Forbidden'], 403);
                if ($status !== 'cancelled') return response()->json(['ok'=>false,'message'=>'Only cancel allowed'], 403);
            }

            if ($status === 'cancelled' && $order->status !== 'cancelled') {
                foreach ($order->items as $it) {
                    Product::where('id', $it->product_id)->increment('stock', $it->quantity);
                }
            }

            $order->status = $status;
            $order->save();

            return response()->json(['ok'=>true,'data'=>$order], 200);
        });
    }
}


