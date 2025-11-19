<?php

use App\Http\Controllers\ProductController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Junges\Kafka\Facades\Kafka;

// Route::get('/user', function (Request $request) {
//     return $request->user();
// })->middleware('auth:sanctum');

Route::apiResource('products', ProductController::class);



Route::post('/test', function (Request $request) {

    // dd($request->all());
    // Get array from request
    $product = $request->only(['name', 'price', 'description']);

    // Simulate existing array of products
    $products = [];

    // Add (push) the new product
    $products[] = [
        'id' => rand(1, 9999), // fake ID
        'name' => $product['name'],
        'price' => $product['price'],
        'description' => $product['description'] ?? null,
        'created_at' => now()->toDateTimeString(),
    ];

    Kafka::publish('kafka')
        ->onTopic('products')
        ->withBodyKey('message', 'product created')
        ->withBodyKey('product', $products[0]) // send the product array
        ->send();
    // Return JSON response
    return response()->json([
        'message' => 'Product created (not stored in DB)',
        'products' => $products
    ]);
});

