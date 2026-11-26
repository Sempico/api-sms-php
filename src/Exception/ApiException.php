<?php

declare(strict_types=1);

namespace Sempico\Api\Exception;

/**
 * The API rejected the request. getErrorCode() returns the `error` value from the API,
 * for example "no_money" or "Incorrect token".
 */
class ApiException extends \RuntimeException implements SempicoException
{
    public function __construct(
        private readonly string $errorCode,
        private readonly int $httpStatus,
        private readonly string $responseBody = '',
        string $message = '',
    ) {
        parent::__construct($message !== '' ? $message : sprintf('Sempico API error "%s" (HTTP %d).', $errorCode, $httpStatus), $httpStatus);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getHttpStatus(): int
    {
        return $this->httpStatus;
    }

    public function getResponseBody(): string
    {
        return $this->responseBody;
    }

    /**
     * Creates the most specific exception for the error code and HTTP status.
     */
    public static function create(string $errorCode, int $httpStatus, string $responseBody = ''): self
    {
        $class = match ($errorCode) {
            'Incorrect token' => AuthenticationException::class,
            'IP is not in WhiteList',
            'You are not allowed to send via API',
            'API is not available' => AccessDeniedException::class,
            'Rejected by daily limit' => DailyLimitException::class,
            'Incorrect data', 'No data', 'Invalid Request' => ValidationException::class,
            'no_money' => InsufficientFundsException::class,
            'incorrect_phone',
            'incorrect_phone_length',
            'no_mcc_mnc',
            'phone_in_black_list',
            'undefined_code' => InvalidPhoneException::class,
            'no_active_aggregator',
            'no_source_price',
            'no_client_price' => RoutingException::class,
            'blocked_originator', 'blocked_shortener_rule' => BlockedContentException::class,
            default => match ($httpStatus) {
                401 => AuthenticationException::class,
                403 => AccessDeniedException::class,
                default => self::class,
            },
        };

        return new $class($errorCode, $httpStatus, $responseBody);
    }
}
