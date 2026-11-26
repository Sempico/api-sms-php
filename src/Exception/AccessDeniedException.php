<?php

declare(strict_types=1);

namespace Sempico\Api\Exception;

/**
 * The IP is not in the white list, or the API is not enabled for the account or its tariff plan.
 */
class AccessDeniedException extends ApiException {}
