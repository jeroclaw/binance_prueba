<?php

namespace App\Handlers\V1;

use Illuminate\Support\Facades\Log;

class GetDataBinanceHadler extends AbstractHandler
{
    public function handle($request)
    {
        try {
            // Definimos el endpoint y params, y luego delegamos al SignedGetHandler
            $request['endpoint'] = '/api/v3/account';
            $request['params']   = $request['params'] ?? [];

            // Ejecutar el handler de GET firmado
            $signed = new SignedGetHandler();
            $request = $signed->handle($request);
            // Normalizamos: dejamos la respuesta útil en $request['account']
            $resp = $request['binance']['lastResponse'] ?? [];
            $request['account'] = $resp;

            return parent::handle($request);
        } catch (\Throwable $th) {
            Log::error('Binance API Error', [
                    'code' => $th->getCode(),
                    'response' => $th->getMessage()
                ]);
        }

    }
}
