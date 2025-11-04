<?php

namespace App\Handlers\V1;

use Illuminate\Support\Facades\Log;

class SyncTimeHandler extends AbstractHandler
{
    // cache estático de drift (ms) y último sync (ms)
    protected static int $driftMs = 0;
    protected static int $lastSyncAtMs = 0;

    public function handle($request)
    {
        try {
            $now = $this->nowMs();
            // Re-sync cada 5 minutos o si se pide explícito en el request
            $force = $request['binance']['forceTimeSync'] ?? false;

            if ($force || $now - self::$lastSyncAtMs > 5 * 60 * 1000) {
                $this->sync($request);
            }

            $request['binance']['driftMs'] = self::$driftMs;
            return parent::handle($request);
        } catch (\Throwable $th) {
            Log::error('Binance API Error', [
                    'code' => $th->getCode(),
                    'response' => $th->getMessage()
                ]);
        }
    }

    protected function sync(array $request)
    {
        $baseUrl = $request['binance']['baseUrl'];

        $localBefore = $this->nowMs();
        $ch = curl_init("{$baseUrl}/api/v3/time");
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 5,
        ]);
        $raw = curl_exec($ch);
        if ($raw === false) {
            Log::warning('Binance time sync failed: '.curl_error($ch));
            curl_close($ch);
            return;
        }
        curl_close($ch);

        $data = json_decode($raw, true);
        if (!isset($data['serverTime'])) {
            Log::warning('Binance time sync: invalid response');
            return;
        }

        $localAfter = $this->nowMs();
        $rtt = $localAfter - $localBefore;
        $latency = (int) floor($rtt / 2);

        $serverTime = (int) $data['serverTime'];
        $estimatedLocalAtResponse = $localAfter - $latency;

        self::$driftMs = $serverTime - $estimatedLocalAtResponse;
        self::$lastSyncAtMs = $localAfter;
    }

    protected function nowMs(): int
    {
        return (int) floor(microtime(true) * 1000);
    }
}
