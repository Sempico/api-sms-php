<?php

declare(strict_types=1);

namespace Sempico\Api\Exception;

/**
 * The request could not be sent or no response was received: DNS, TLS, timeout and so on.
 * The SMS may or may not have been created.
 */
class TransportException extends \RuntimeException implements SempicoException {}
