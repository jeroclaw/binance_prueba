<?php

namespace App\Handlers\V1;

use Illuminate\Support\Facades\Log;

class EnsureConfigHandler extends AbstractHandler
{
    public function handle($request)
    {
        try {
            //code...
            $apiKey    = config('services.binance.key');
            $apiSecret = config('services.binance.secret');

            if (!$apiKey || !$apiSecret) {
                Log::error('Binance API config missing.');
                throw new \RuntimeException('Faltan BINANCE_API_KEY o BINANCE_API_SECRET en .env');
            }

            $request['binance'] = $request['binance'] ?? [];
            $request['binance']['apiKey']    = $apiKey;
            $request['binance']['apiSecret'] = $apiSecret;
            $request['binance']['baseUrl']   = env('BINANCE_USE_TESTNET', false)
                ? 'https://testnet.binance.vision'
                : 'https://api.binance.com';

            // recvWindow por defecto (podés ajustarlo por request)
            $request['binance']['recvWindow'] = $request['binance']['recvWindow'] ?? 5000;

            return parent::handle($request);
        } catch (\Throwable $th) {
            Log::error('Binance API Error', [
                    'code' => $th->getCode(),
                    'response' => $th->getMessage()
                ]);
        }
    }
}
