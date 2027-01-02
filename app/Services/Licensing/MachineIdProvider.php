<?php

namespace App\Services\Licensing;

interface MachineIdProvider
{
    /**
     * Stable machine code for this PC, formatted like GS-XXXX-XXXX-XXXX-XXXX.
     *
     * @param  bool  $fresh  Re-read the stored ID instead of using the in-memory value.
     */
    public function machineId(bool $fresh = false): string;
}
