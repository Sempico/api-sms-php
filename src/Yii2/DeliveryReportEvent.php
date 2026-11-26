<?php

declare(strict_types=1);

namespace Sempico\Api\Yii2;

use Sempico\Api\Webhook\DeliveryReport;
use yii\base\Event;

class DeliveryReportEvent extends Event
{
    public DeliveryReport $report;
}
