<?php

namespace App\Http\Controllers\V1;

use App\Http\Controllers\Controller;
use App\Service\V1\BinanceService;
use Illuminate\Http\Request;

class BinanceController extends Controller
{
    public function dashboard()
    {
        // Vista con el widget de precio en tiempo real (WebSocket)
        // y un botón para traer balance (o lo cargamos al render).
        return view('binance.dashboard');
    }

    public function balance(BinanceService $binance)
    {
        try {
            $balances = $binance->balances();
            return response()->json([
                'ok' => true,
                'balances' => $balances,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'ok' => false,
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
