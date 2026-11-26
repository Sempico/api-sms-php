<?php

declare(strict_types=1);

namespace Sempico\Api\Exception;

/**
 * A delivery report request is not valid: wrong API_KEY header or missing parameters.
 */
class InvalidWebhookException extends \RuntimeException implements SempicoException {}
