<?php

declare(strict_types=1);

namespace Sempico\Api\Sms;

use Sempico\Api\Exception\ApiException;
use Sempico\Api\Exception\TransportException;
use Sempico\Api\SempicoClient;

final class SmsService
{
    public function __construct(private readonly SempicoClient $client) {}

    /**
     * Sends one SMS, HLR or MNP request.
     *
     * @throws ApiException       when the API rejects the request
     * @throws TransportException when the API cannot be reached
     */
    public function send(SendRequest $request): SendResult
    {
        $response = $this->client->get('send', $request->toQuery());

        return SendResult::fromArray($this->client->decodeOrThrow($response), $response->body);
    }

    /**
     * Shortcut for send(SendRequest::create(...)).
     */
    public function sendText(string $phone, string $senderId, string $text): SendResult
    {
        return $this->send(SendRequest::create($phone, $senderId, $text));
    }

    /**
     * Shows how the replacement rules of the account will change the SMS, or why it will be rejected.
     * A rejection is returned as a result with $allowed = false, not thrown.
     *
     * @throws ApiException       on authorization and access errors
     * @throws TransportException when the API cannot be reached
     */
    public function checkReplacement(string $phone, string $senderId, string $text): ReplacementResult
    {
        $response = $this->client->get('replacement', [
            'phone' => $phone,
            'senderID' => $senderId,
            'text' => $text,
        ]);

        $data = $this->client->decode($response);

        // A rejected replacement has the per-phone shape {"<phone>": {"status": false, ...}} with HTTP 400.
        if ($response->status === 400 && \is_array($data) && !isset($data['error'])) {
            return ReplacementResult::fromArray($data, $response->status, $response->body);
        }

        return ReplacementResult::fromArray($this->client->decodeOrThrow($response), $response->status, $response->body);
    }
}
