<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Sempico\Api\Webhook\DeliveryReport;

/**
 * Fired by the DLR route for every delivery report.
 */
final class DeliveryReportReceived
{
    use Dispatchable;

    public function __construct(public readonly DeliveryReport $report) {}
}
