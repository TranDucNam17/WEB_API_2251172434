<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    // GET /api/products
    public function index(Request $request)
{
    $page  = max((int) $request->query('page', 1), 1);
    $limit = (int) $request->query('limit', 10);
    $limit = ($limit > 0 && $limit <= 100) ? $limit : 10;

    $q = \App\Models\Product::query();

    // search in name, description, brand
    if ($request->filled('search')) {
        $search = trim($request->query('search'));
        $q->where(function ($w) use ($search) {
            $w->where('name', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%")
              ->orWhere('brand', 'like', "%{$search}%");
        });
    }

    // filter category
    if ($request->filled('category')) {
        $q->where('category', $request->query('category'));
    }

    // price range
    if ($request->filled('min_price')) {
        $q->where('price', '>=', (float)$request->query('min_price'));
    }
    if ($request->filled('max_price')) {
        $q->where('price', '<=', (float)$request->query('max_price'));
    }

    // available_only=true -> stock > 0 and is_available = 1
    $availableOnly = $request->query('available_only');
    if ($availableOnly === 'true' || $availableOnly === true || $availableOnly === '1') {
        $q->where('is_available', true)->where('stock', '>', 0);
    }

    $paginator = $q->orderBy('id', 'desc')->paginate($limit, ['*'], 'page', $page);

    return response()->json([
        'ok' => true,
        'meta' => [
            'page' => $paginator->currentPage(),
            'limit' => $paginator->perPage(),
            'total' => $paginator->total(),
            'last_page' => $paginator->lastPage(),
        ],
        'data' => $paginator->items(),
    ]);
}


    // POST /api/products
    public function store(Request $request)
    {
        $data = $request->validate([
        'name' => 'required|string|max:191',
        'description' => 'nullable|string',
        'price' => 'required|numeric|min:0',
        'category' => 'required|in:Electronics,Clothing,Food,Books,Toys',
        'brand' => 'nullable|string|max:100',
        'stock' => 'required|integer|min:0',
        'image_url' => 'nullable|string|max:500',
        'is_available' => 'nullable|boolean',
    ]);

        $product = \App\Models\Product::create($data);

        return response()->json(['ok' => true, 'data' => $product], 201);
    }

    // GET /api/products/{id}
    public function show($id)
    {
        $product = \App\Models\Product::findOrFail($id);

        return response()->json([
            'ok' => true,
            'data' => $product,
        ]);
    }


    // PUT /api/products/{id}
    public function update(Request $request, $id)
    {
        $product = \App\Models\Product::findOrFail($id);

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:191',
            'description' => 'nullable|string',
            'price' => 'sometimes|required|numeric|min:0',
            'category' => 'sometimes|required|in:Electronics,Clothing,Food,Books,Toys',
            'brand' => 'nullable|string|max:100',
            'stock' => 'sometimes|required|integer|min:0',
            'image_url' => 'nullable|string|max:500',
            'is_available' => 'nullable|boolean',
        ]);

        $product->update($data);

        return response()->json(['ok' => true, 'data' => $product]);
    }


    // DELETE /api/products/{id}
        public function destroy($id)
    {
        $product = \App\Models\Product::findOrFail($id);

        $hasUndelivered = \App\Models\OrderItem::where('product_id', $product->id)
            ->whereHas('order', function ($q) {
                $q->where('status', '!=', 'delivered');
            })
            ->exists();

        if ($hasUndelivered) {
            return response()->json([
                'ok' => false,
                'message' => 'Cannot delete product because it is referenced by order_items in undelivered orders',
            ], 400);
        }

        \App\Models\OrderItem::where('product_id', $product->id)
            ->whereHas('order', function ($q) {
                $q->where('status', 'delivered');
            })
            ->delete();

        $product->delete();

        return response()->json([
            'ok' => true,
            'message' => 'Product deleted',
        ]);
    }

        public function search(Request $request)
    {
        $request->validate([
            'q' => 'required|string|min:1',
            'limit' => 'nullable|integer|min:1|max:50',
            'sort' => 'nullable|in:price_asc,price_desc,newest,rating_desc',
        ]);

        $qText = trim($request->query('q'));
        $limit = (int)($request->query('limit', 10));

        $q = \App\Models\Product::query()
            ->where(function ($w) use ($qText) {
                $w->where('name', 'like', "%{$qText}%")
                ->orWhere('description', 'like', "%{$qText}%")
                ->orWhere('brand', 'like', "%{$qText}%");
            });

        if ($request->filled('category')) {
            $q->where('category', $request->query('category'));
        }

        if ($request->query('available_only') === 'true' || $request->query('available_only') === '1') {
            $q->where('is_available', true)->where('stock', '>', 0);
        }

        // sort
        $sort = $request->query('sort', 'newest');
        if ($sort === 'price_asc') $q->orderBy('price', 'asc');
        elseif ($sort === 'price_desc') $q->orderBy('price', 'desc');
        elseif ($sort === 'rating_desc') $q->orderBy('rating', 'desc');
        else $q->orderBy('id', 'desc');

        $items = $q->limit($limit)->get();

        return response()->json([
            'ok' => true,
            'q' => $qText,
            'data' => $items,
        ]);
    }


}
