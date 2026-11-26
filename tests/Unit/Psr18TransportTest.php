<?php

declare(strict_types=1);

namespace Sempico\Api\Tests\Unit;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\HttpFactory;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;
use Sempico\Api\Exception\TransportException;
use Sempico\Api\Http\Psr18Transport;
use Sempico\Api\SempicoClient;

final class Psr18TransportTest extends TestCase
{
    public function testSendsThroughPsr18Client(): void
    {
        $history = [];
        $stack = HandlerStack::create(new MockHandler([new Response(200, [], '{"12345678910":42}')]));
        $stack->push(Middleware::history($history));

        $client = new SempicoClient('tok', new Psr18Transport(new Client(['handler' => $stack]), new HttpFactory()));
        $result = $client->sms()->sendText('12345678910', 'SMS', 'Hi');

        self::assertSame(42, $result->idState());
        self::assertIsArray($history[0]);
        $request = $history[0]['request'];
        self::assertInstanceOf(Request::class, $request);
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/send', $request->getUri()->getPath());
        self::assertStringStartsWith('sempico-php/', $request->getHeaderLine('User-Agent'));
    }

    public function testTokenIsRemovedFromErrorMessage(): void
    {
        $mock = new MockHandler([
            static fn(RequestInterface $r): ConnectException => new ConnectException('cURL error 28: timeout for ' . $r->getUri(), $r),
        ]);
        $client = new SempicoClient('secret+token/1', new Psr18Transport(new Client(['handler' => HandlerStack::create($mock)]), new HttpFactory()));

        try {
            $client->sms()->sendText('1', 'S', 'T');
            self::fail('Exception expected');
        } catch (TransportException $e) {
            self::assertStringContainsString('timeout', $e->getMessage());
            self::assertStringNotContainsString('secret', $e->getMessage());
            self::assertNull($e->getPrevious());
        }
    }
}
