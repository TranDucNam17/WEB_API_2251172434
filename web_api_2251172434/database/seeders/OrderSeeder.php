<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0;');
        DB::table('order_items')->truncate();
        DB::table('orders')->truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1;');

        // Lấy customers + products
        $customerIds = DB::table('customers')->pluck('id')->all();

        // Lấy products có stock > 0
        $products = DB::table('products')->select('id','price','stock')->where('stock', '>', 0)->get()->keyBy('id');

        if (count($customerIds) === 0 || $products->count() === 0) {
            throw new \RuntimeException('Need customers and products before seeding orders.');
        }

        $statuses = ['pending','confirmed','processing','shipped','delivered','cancelled'];
        $paymentMethods = ['cash','card','bank_transfer', null];
        $paymentStatuses = ['pending','paid','failed'];

        $now = now();

        DB::transaction(function () use ($customerIds, $products, $statuses, $paymentMethods, $paymentStatuses, $now) {

            for ($i = 1; $i <= 8; $i++) {
                $customerId = $customerIds[array_rand($customerIds)];

                // 1 order có 1-4 items
                $itemsCount = rand(1, 4);

                // chọn sản phẩm ngẫu nhiên (tránh trùng trong 1 order)
                $availableProductIds = array_values($products->keys()->all());
                shuffle($availableProductIds);
                $picked = array_slice($availableProductIds, 0, min($itemsCount, count($availableProductIds)));

                $orderDate = $now->copy()->subDays(rand(0, 20))->subMinutes(rand(0, 600));
                $shippingFee = (rand(0, 1) === 1) ? 0 : rand(10, 50); // đơn giản: 0 hoặc 10-50
                $status = $statuses[array_rand($statuses)];
                $paymentMethod = $paymentMethods[array_rand($paymentMethods)];
                $paymentStatus = $paymentStatuses[array_rand($paymentStatuses)];

                // tạo order_number kiểu ORD-YYYYMMDD-XXXXXX
                $orderNumber = 'ORD-'.$orderDate->format('Ymd').'-'.str_pad((string)rand(1, 999999), 6, '0', STR_PAD_LEFT);

                // tránh trùng order_number hiếm gặp
                while (DB::table('orders')->where('order_number', $orderNumber)->exists()) {
                    $orderNumber = 'ORD-'.$orderDate->format('Ymd').'-'.str_pad((string)rand(1, 999999), 6, '0', STR_PAD_LEFT);
                }

                // tính subtotal + tạo items
                $subtotal = 0.0;
                $orderItemsRows = [];

                foreach ($picked as $productId) {
                    $p = $products[$productId];

                    // quantity không được vượt stock hiện tại
                    $maxQty = min(5, (int)$p->stock);
                    if ($maxQty <= 0) continue;

                    $qty = rand(1, $maxQty);
                    $priceAtOrder = (float)$p->price;

                    $subtotal += $priceAtOrder * $qty;

                    $orderItemsRows[] = [
                        'product_id' => $productId,
                        'quantity' => $qty,
                        'price' => $priceAtOrder,
                        'created_at' => $orderDate,
                    ];

                    // trừ stock ngay tại seed
                    $products[$productId]->stock = (int)$p->stock - $qty;
                }

                // nếu không pick được item nào (hiếm) thì skip order này
                if (count($orderItemsRows) === 0) {
                    continue;
                }

                $total = $subtotal + $shippingFee;

                $orderId = DB::table('orders')->insertGetId([
                    'customer_id' => $customerId,
                    'order_number' => $orderNumber,
                    'subtotal' => $subtotal,
                    'shipping_fee' => $shippingFee,
                    'total' => $total,
                    'order_date' => $orderDate,
                    'shipping_address' => 'Sample Address '.Str::upper(Str::random(6)),
                    'status' => $status,
                    'payment_method' => $paymentMethod,
                    'payment_status' => $paymentStatus,
                    'notes' => (rand(0, 3) === 0) ? 'Please call before delivery.' : null,
                    'created_at' => $orderDate,
                    'updated_at' => $orderDate,
                ]);

                // gắn order_id vào rows rồi insert
                foreach ($orderItemsRows as &$row) {
                    $row['order_id'] = $orderId;
                }
                unset($row);

                DB::table('order_items')->insert($orderItemsRows);
            }

            // cập nhật stock thật vào DB + cập nhật is_available theo stock
            foreach ($products as $p) {
                DB::table('products')->where('id', $p->id)->update([
                    'stock' => max(0, (int)$p->stock),
                    'is_available' => ((int)$p->stock > 0),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}
