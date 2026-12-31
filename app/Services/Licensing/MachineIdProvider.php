<?php

namespace App\Services\Licensing;

interface MachineIdProvider
{
    /**
     * Stable machine code for this PC, formatted like GS-XXXX-XXXX-XXXX-XXXX.
     *
     * @param  bool  $fresh  Skip the local cache and recalculate from hardware.
     */
    public function machineId(bool $fresh = false): string;
}
