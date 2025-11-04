<?php
namespace App\Service\V1;

use App\Handlers\V1\GetDataBinanceHadler;
use App\Handlers\V1\EnsureConfigHandler;
use App\Handlers\V1\SyncTimeHandler;
use Illuminate\Support\Facades\Log;

class BinanceService
{
    protected $GetDataBinanceHadler;

    protected $SyncTimeHandler;

    protected $EnsureConfigHandler;

    public function __construct()
    {
        $this->GetDataBinanceHadler = new GetDataBinanceHadler();
        $this->SyncTimeHandler = new SyncTimeHandler();
        $this->EnsureConfigHandler = new EnsureConfigHandler();
    }

    public function balances(): array
    {
        $this->EnsureConfigHandler
        ->setNetx($this->SyncTimeHandler)
        ->setNetx($this->GetDataBinanceHadler);
        $data = $this->EnsureConfigHandler->handle([]);
        $balances = $data['account']['balances'] ?? [];
        return array_values(array_filter($balances, function ($b) {
            return (float)$b['free'] > 0 || (float)$b['locked'] > 0;
        }));
    }
}
