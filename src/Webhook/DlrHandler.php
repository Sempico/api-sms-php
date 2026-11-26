<?php

declare(strict_types=1);

namespace Sempico\Api\Webhook;

use Psr\Http\Message\ServerRequestInterface;
use Sempico\Api\Enum\DeliveryState;
use Sempico\Api\Exception\InvalidWebhookException;

/**
 * Reads delivery reports that Sempico sends with GET to your callback_url.
 *
 * Check the API_KEY header: set a security key in the Web app and pass it here.
 * When the confirmation mode is enabled for the account, the answer must be the id_state
 * of the report; responseBody() returns it.
 *
 *     $handler = new DlrHandler(apiKey: getenv('SEMPICO_WEBHOOK_KEY'), confirmationMode: true);
 *     $report = $handler->fromGlobals();
 *     // save $report ...
 *     echo $handler->responseBody($report);
 */
final class DlrHandler
{
    public const API_KEY_HEADER = 'API_KEY';

    public function __construct(
        #[\SensitiveParameter]
        private readonly ?string $apiKey = null,
        private readonly bool $confirmationMode = false,
    ) {}

    /**
     * @param array<array-key, mixed> $query   Query parameters of the request ($_GET)
     * @param array<string, string|list<string>> $headers Headers of the request, any case of names
     *
     * @throws InvalidWebhookException
     */
    public function parse(array $query, array $headers = []): DeliveryReport
    {
        $this->verify($headers);

        $idState = $query['id_state'] ?? null;
        if (!\is_scalar($idState) || !ctype_digit((string) $idState)) {
            throw new InvalidWebhookException('Delivery report has no valid id_state parameter.');
        }

        $state = $query['state'] ?? null;
        if (!\is_string($state) || $state === '') {
            throw new InvalidWebhookException('Delivery report has no state parameter.');
        }

        $error = $query['error'] ?? null;
        $time = $query['time'] ?? null;
        $hlr = $query['hlr'] ?? [];

        return new DeliveryReport(
            idState: (int) $idState,
            state: DeliveryState::tryFrom(strtoupper($state)),
            rawState: $state,
            rawTime: \is_scalar($time) ? (string) $time : null,
            errorCode: \is_scalar($error) && is_numeric($error) && (int) $error !== 0 ? (int) $error : null,
            hlr: \is_array($hlr) ? $hlr : [],
            raw: $query,
        );
    }

    /**
     * Reads the report from a PSR-7 request (Slim, Mezzio, Spiral and others).
     *
     * @throws InvalidWebhookException
     */
    public function parseRequest(ServerRequestInterface $request): DeliveryReport
    {
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[(string) $name] = array_values($values);
        }

        return $this->parse($request->getQueryParams(), $headers);
    }

    /**
     * Reads the report from $_GET and $_SERVER.
     *
     * @throws InvalidWebhookException
     */
    public function fromGlobals(): DeliveryReport
    {
        $headers = [];
        foreach ($_SERVER as $name => $value) {
            if (\is_string($name) && str_starts_with($name, 'HTTP_') && \is_string($value)) {
                $headers[substr($name, 5)] = $value;
            }
        }

        return $this->parse($_GET, $headers);
    }

    /**
     * Body of the answer that confirms the report. Send it with HTTP 200.
     */
    public function responseBody(DeliveryReport $report): string
    {
        return $this->confirmationMode ? (string) $report->idState : 'OK';
    }

    /**
     * Plain PHP: reads the report, calls $onReport and sends the answer.
     * Answers 403 to a request with a wrong API_KEY and 400 to a request without a report.
     *
     * @param callable(DeliveryReport): void $onReport
     */
    public function handleGlobals(callable $onReport): void
    {
        try {
            $report = $this->fromGlobals();
        } catch (InvalidWebhookException $e) {
            http_response_code($e->getCode() === 403 ? 403 : 400);
            echo 'Bad request';

            return;
        }

        $onReport($report);

        http_response_code(200);
        header('Content-Type: text/plain; charset=utf-8');
        echo $this->responseBody($report);
    }

    /**
     * @param array<string, string|list<string>> $headers
     */
    private function verify(array $headers): void
    {
        if ($this->apiKey === null || $this->apiKey === '') {
            return;
        }

        $given = self::header($headers, self::API_KEY_HEADER);

        if ($given === null || !hash_equals($this->apiKey, $given)) {
            throw new InvalidWebhookException('Delivery report has a wrong or no API_KEY header.', 403);
        }
    }

    /**
     * Finds a header by name. API_KEY, api-key and HTTP_API_KEY are the same header.
     *
     * @param array<string, string|list<string>> $headers
     */
    private static function header(array $headers, string $name): ?string
    {
        $normalize = static fn(string $n): string => str_replace('-', '_', strtoupper($n));
        $wanted = $normalize($name);

        foreach ($headers as $key => $value) {
            $key = $normalize((string) $key);
            if ($key === $wanted || $key === 'HTTP_' . $wanted) {
                $value = \is_array($value) ? ($value[0] ?? null) : $value;

                return \is_string($value) ? $value : null;
            }
        }

        return null;
    }
}
