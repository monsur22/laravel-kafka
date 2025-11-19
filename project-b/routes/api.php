<?php

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Junges\Kafka\Facades\Kafka;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

// Route::get('/consume', function (Request $request) {
//     $receivedMessages = [];

//     Kafka::consumer(['products'], null, 'kafka') // topic, groupId=null (default), broker name
//         ->withHandler(function ($message) use (&$receivedMessages) {

//             // Get the Kafka message body (JSON you sent)
//             $body = $message->getBody();

//             // Example structure might look like:
//             // {
//             //   "message": "product created",
//             //   "product": { "name": "iPhone 16", "price": 1200, "description": "Latest Apple smartphone" }
//             // }

//             $receivedMessages[] = [
//                 'message' => $body['message'] ?? 'No message key',
//                 'product' => $body['product'] ?? null,
//             ];
//         })
//         ->build()
//         ->consume();

//     return response()->json([
//         'topic' => 'products',
//         'received' => $receivedMessages
//     ]);
// });

Route::post('/orders', function (Request $request) {
    $request->validate([
        'product_id' => 'required|integer',
        'quantity' => 'required|integer|min:1',
        'customer_name' => 'required|string|max:255',
    ]);

    $productServiceUrl = env('PRODUCT_SERVICE_URL', 'http://project-a-nginx/api/');
    $response = Http::get($productServiceUrl . 'products/' . $request->product_id);
    // dd($response);

    if ($response->failed()) {
        return response()->json(['error' => 'Product not found'], 404);
    }

    $product = json_decode($response->body(), true);

    $order = Order::create([
        'product_id' => $product['id'],
        'quantity' => $request->quantity,
        'customer_name' => $request->customer_name,
        'total' => (float)$product['price'] * $request->quantity,
    ]);

    Kafka::publish('kafka')
        ->onTopic('order-created')
        ->withBodyKey('order', $order)
        ->send();

    return response()->json([
        'message' => 'Order created successfully',
        'order' => $order,
    ], 201);
});


Route::get('/consume', function () {
    $receivedMessages = [];

    // Create a consumer for 'products' topic
    $consumer = Kafka::consumer(['products'], 'service-b-group', 'kafka')
        ->withHandler(function ($message) use (&$receivedMessages) {
            $body = $message->getBody();
            $receivedMessages[] = [
                'message' => $body['message'] ?? '',
                'product' => $body['product'] ?? [],
            ];
        })
        ->build();

    // Poll Kafka for 1 second (1000 ms) and return whatever messages are available
    $consumer->consume(1000);

    return response()->json([
        'topic' => 'products',
        'received' => $receivedMessages,
    ]);
});
