<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel\Http;

use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Sempico\Api\Exception\InvalidWebhookException;
use Sempico\Api\Laravel\Events\DeliveryReportReceived;
use Sempico\Api\Webhook\DlrHandler;

final class DlrController
{
    public function __construct(
        private readonly DlrHandler $handler,
        private readonly Dispatcher $events,
    ) {}

    public function __invoke(Request $request): Response
    {
        try {
            /** @var array<string, string|list<string>> $headers */
            $headers = array_map(static fn(array $values): array => array_values(array_filter($values, 'is_string')), $request->headers->all());
            $report = $this->handler->parse($request->query->all(), $headers);
        } catch (InvalidWebhookException $e) {
            return new Response('Bad request', $e->getCode() === 403 ? 403 : 400);
        }

        $this->events->dispatch(new DeliveryReportReceived($report));

        return new Response($this->handler->responseBody($report), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
