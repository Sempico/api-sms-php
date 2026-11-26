<?php

declare(strict_types=1);

namespace Sempico\Api\Tests;

use Sempico\Api\Http\Response;
use Sempico\Api\Http\TransportInterface;

final class FakeTransport implements TransportInterface
{
    /** @var list<array{url: string, headers: array<string, string>}> */
    public array $requests = [];

    /** @var list<Response> */
    private array $responses;

    public function __construct(Response ...$responses)
    {
        $this->responses = array_values($responses);
    }

    public static function json(int $status, mixed $data): self
    {
        return new self(new Response($status, json_encode($data, JSON_THROW_ON_ERROR)));
    }

    public function get(string $url, array $headers = []): Response
    {
        $this->requests[] = ['url' => $url, 'headers' => $headers];

        return array_shift($this->responses) ?? throw new \LogicException('No more fake responses.');
    }

    /**
     * @return array<array-key, mixed>
     */
    public function lastQuery(): array
    {
        $url = end($this->requests)['url'] ?? '';
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        return $query;
    }

    public function lastPath(): string
    {
        return (string) parse_url(end($this->requests)['url'] ?? '', PHP_URL_PATH);
    }
}
