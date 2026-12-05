<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\FaultTicket;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LampFaultDetected
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public FaultTicket $faultTicket,
    ) {}
}
