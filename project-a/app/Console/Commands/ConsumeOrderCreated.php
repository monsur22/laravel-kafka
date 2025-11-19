<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Product;
use Junges\Kafka\Facades\Kafka; // if using Junges/Kafka
use Illuminate\Support\Facades\Log;

class ConsumeOrderCreated extends Command
{
    protected $signature = 'app:consume-orders';
    protected $description = 'Consume order-created events and update product stock';

        public function handle()
    {
        $this->info("Listening for order-created events...");

        Kafka::consumer(['order-created'], null, 'kafka')
            ->withHandler(function ($message) {
                // ✅ Correct: Get the decoded payload
                $body = $message->getBody();

                $data = $body['order'] ?? null;

                if (!$data) {
                    Log::warning("Received empty order message");
                    return;
                }

                $productId = $data['product_id'];
                $quantity = $data['quantity'];
                $orderId = $data['id'] ?? null;

                $product = Product::find($productId);

                if ($product && $product->stock >= $quantity) {
                    $product->decrement('stock', $quantity);
                    Log::info("✅ Product {$productId} stock decremented by {$quantity} for order {$orderId}");
                } else {
                    Log::warning("⚠️ Product {$productId} has insufficient stock for order {$orderId}");
                }
            })
            ->build()
            ->consume();
    }
}
