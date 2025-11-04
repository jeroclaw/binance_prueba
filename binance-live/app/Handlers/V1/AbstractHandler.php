<?php

namespace App\Handlers\V1;

abstract class AbstractHandler
{
    protected $nextHandler;
    public function setNetx(AbstractHandler $handler): AbstractHandler
    {
        $this->nextHandler = $handler;
        return $handler;
    }
    public function handle($request)
    {
        if ($this->nextHandler) {
            return $this->nextHandler->handle($request);
        }
        return $request;
    }
}
