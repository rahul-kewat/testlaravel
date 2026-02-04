<?php

namespace App\Services;

use App\Models\DispatchAction;

class DownstreamActionService
{
    /**
     * Execute downstream action (simulated).
     *
     * @param  array  $data
     * @return DispatchAction
     */
    public function execute(array $data): DispatchAction
    {
        return DispatchAction::create($data);
    }
}
