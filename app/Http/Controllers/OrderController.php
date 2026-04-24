<?php

namespace App\Http\Controllers;

use App\Services\OrderService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function store(Request $request, OrderService $service)
    {
        $order = $service->createOrder([
            'type' => $request->type,
            'user_id' => $request->user_id
        ]);

        return response()->json($order);
    }
}
