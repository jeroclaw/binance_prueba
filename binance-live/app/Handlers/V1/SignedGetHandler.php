<?php

namespace App\Handlers\V1;

use Illuminate\Support\Facades\Log;

class SignedGetHandler extends AbstractHandler
{
    public function handle($request)
    {
        try {
            //code...
            $bin = $request['binance'] ?? [];
            $apiKey     = $bin['apiKey'] ?? null;
            $apiSecret  = $bin['apiSecret'] ?? null;
            $baseUrl    = $bin['baseUrl'] ?? null;
            $recvWindow = $bin['recvWindow'] ?? 5000;
            $driftMs    = $bin['driftMs'] ?? 0;

            $endpoint = $request['endpoint'] ?? null;
            $params   = $request['params'] ?? [];

            if (!$apiKey || !$apiSecret || !$baseUrl || !$endpoint) {
                throw new \InvalidArgumentException('SignedGetHandler: faltan datos (api/baseUrl/endpoint).');
            }

            $attempts = 0;
            do {
                $attempts++;

                $timestamp = $this->nowMs() + $driftMs;
                $all = array_merge($params, [
                    'recvWindow' => $recvWindow,
                    'timestamp'  => $timestamp,
                ]);

                $query = http_build_query($all, '', '&');
                $signature = hash_hmac('sha256', $query, $apiSecret);
                $url = "{$baseUrl}{$endpoint}?{$query}&signature={$signature}";

                $ch = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_HTTPHEADER => ["X-MBX-APIKEY: {$apiKey}"],
                    CURLOPT_TIMEOUT => 10,
                ]);
                $raw = curl_exec($ch);
                if ($raw === false) {
                    $err = curl_error($ch);
                    curl_close($ch);
                    throw new \RuntimeException("cURL error: {$err}");
                }
                curl_close($ch);

                $data = json_decode($raw, true);

                // error Binance
                if (is_array($data) && isset($data['code']) && (int)$data['code'] < 0) {
                    // -1021 => fuera de recvWindow: forzamos resync y reintento una vez
                    if ((int)$data['code'] === -1021 && $attempts < 2) {
                        Log::warning('Binance -1021: re-sync & retry');
                        // marcamos para que el siguiente handler de tiempo resync (si la cadena lo re-ejecuta)
                        $request['binance']['forceTimeSync'] = true;
                        // resync inmediato sin volver a entrar a la cadena completa
                        $this->forceSyncTime($request);
                        // actualizar drift en $driftMs
                        $driftMs = $request['binance']['driftMs'] ?? 0;
                        continue;
                    }
                    $msg = $data['msg'] ?? 'Binance API error';
                    throw new \RuntimeException("Binance API Error {$data['code']}: {$msg}");
                }

                // Guardamos la respuesta genérica por si la necesita el próximo handler
                $request['binance']['lastResponse'] = $data;
                return parent::handle($request);

            } while ($attempts < 2);

            return parent::handle($request);
        } catch (\Throwable $th) {
            Log::error('Binance API Error', [
                    'code' => $th->getCode(),
                    'response' => $th->getMessage()
                ]);
        }
    }

    protected function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    /**
     * Reutiliza la lógica de SyncTimeHandler sin romper el chain actual
     */
    protected function forceSyncTime(array &$request): void
    {
        $sync = new SyncTimeHandler();
        $request = $sync->handle($request);
    }
}
