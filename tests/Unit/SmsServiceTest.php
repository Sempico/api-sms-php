<?php

declare(strict_types=1);

namespace Sempico\Api\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sempico\Api\Enum\MessageType;
use Sempico\Api\Exception\AccessDeniedException;
use Sempico\Api\Exception\ApiException;
use Sempico\Api\Exception\AuthenticationException;
use Sempico\Api\Exception\BlockedContentException;
use Sempico\Api\Exception\DailyLimitException;
use Sempico\Api\Exception\InsufficientFundsException;
use Sempico\Api\Exception\InvalidPhoneException;
use Sempico\Api\Exception\RoutingException;
use Sempico\Api\Exception\UnexpectedResponseException;
use Sempico\Api\Exception\ValidationException;
use Sempico\Api\Http\Response;
use Sempico\Api\SempicoClient;
use Sempico\Api\Sms\SendRequest;
use Sempico\Api\Tests\FakeTransport;

final class SmsServiceTest extends TestCase
{
    public function testSendSinglePart(): void
    {
        $transport = FakeTransport::json(200, ['12345678910' => 1855153903]);
        $client = new SempicoClient('secret-token', $transport);

        $result = $client->sms()->sendText('12345678910', 'SMS', 'Hello world!');

        self::assertSame('12345678910', $result->phone);
        self::assertSame([1855153903], $result->idStates);
        self::assertSame(1855153903, $result->idState());
        self::assertFalse($result->isMultipart());

        self::assertStringStartsWith('https://api.sempico.solutions/send?', $transport->requests[0]['url']);
        self::assertSame([
            'token' => 'secret-token',
            'phone' => '12345678910',
            'senderID' => 'SMS',
            'text' => 'Hello world!',
        ], $transport->lastQuery());
        self::assertStringStartsWith('sempico-php/', $transport->requests[0]['headers']['User-Agent']);
    }

    public function testSendMultiPart(): void
    {
        $transport = FakeTransport::json(200, ['12345678910' => [['id_state' => 1855153223], ['id_state' => 1855443903]]]);

        $result = (new SempicoClient('t', $transport))->sms()->sendText('12345678910', 'SMS', str_repeat('a', 300));

        self::assertSame([1855153223, 1855443903], $result->idStates);
        self::assertSame(2, $result->parts());
        self::assertTrue($result->isMultipart());
    }

    public function testAllParametersAreSent(): void
    {
        $transport = FakeTransport::json(200, ['380501234567' => 1]);
        $request = SendRequest::create('380501234567', 'Shop', 'Привіт & bye')
            ->withType(MessageType::FlashSms)
            ->withLifetime(3600)
            ->withSendAt(new \DateTimeImmutable('2026-12-01 09:30:00'))
            ->withCallbackUrl('https://example.com/dlr?x=1')
            ->withDelivery(false)
            ->withShortener(['enabled' => 1])
            ->withParameter('custom', 'v');

        (new SempicoClient('t', $transport))->sms()->send($request);

        self::assertSame([
            'token' => 't',
            'custom' => 'v',
            'phone' => '380501234567',
            'senderID' => 'Shop',
            'text' => 'Привіт & bye',
            'type' => 'flashsms',
            'lifetime' => '3600',
            'beginDate' => '2026-12-01',
            'beginTime' => '09:30:00',
            'callback_url' => 'https://example.com/dlr?x=1',
            'delivery' => 'FALSE',
            'shortener' => ['enabled' => '1'],
        ], $transport->lastQuery());
        self::assertStringContainsString('text=%D0%9F', $transport->requests[0]['url']);
    }

    public function testRequestIsImmutable(): void
    {
        $a = SendRequest::create('1', 'S', 'T');
        $b = $a->withLifetime(10);

        self::assertNull($a->lifetime);
        self::assertSame(10, $b->lifetime);
        self::assertSame('1', $b->phone);
    }

    /**
     * @return iterable<string, array{int, string, class-string<ApiException>}>
     */
    public static function errors(): iterable
    {
        yield 'token' => [401, 'Incorrect token', AuthenticationException::class];
        yield 'whitelist' => [403, 'IP is not in WhiteList', AccessDeniedException::class];
        yield 'api off' => [403, 'You are not allowed to send via API', AccessDeniedException::class];
        yield 'tariff' => [403, 'API is not available', AccessDeniedException::class];
        yield 'limit' => [400, 'Rejected by daily limit', DailyLimitException::class];
        yield 'data' => [400, 'Incorrect data', ValidationException::class];
        yield 'money' => [400, 'no_money', InsufficientFundsException::class];
        yield 'phone' => [400, 'incorrect_phone_length', InvalidPhoneException::class];
        yield 'blacklist' => [400, 'phone_in_black_list', InvalidPhoneException::class];
        yield 'route' => [400, 'no_active_aggregator', RoutingException::class];
        yield 'price' => [400, 'no_client_price', RoutingException::class];
        yield 'sender' => [400, 'blocked_originator', BlockedContentException::class];
        yield 'unknown 400' => [400, 'something_new', ApiException::class];
        yield 'unknown 401' => [401, 'Something new', AuthenticationException::class];
    }

    /**
     * @param class-string<ApiException> $class
     */
    #[DataProvider('errors')]
    public function testErrorsAreThrownAsExceptions(int $status, string $error, string $class): void
    {
        $client = new SempicoClient('t', FakeTransport::json($status, ['error' => $error]));

        try {
            $client->sms()->sendText('1', 'S', 'T');
            self::fail('Exception expected');
        } catch (ApiException $e) {
            self::assertSame($class, $e::class);
            self::assertSame($error, $e->getErrorCode());
            self::assertSame($status, $e->getHttpStatus());
        }
    }

    public function testNonJsonResponse(): void
    {
        $client = new SempicoClient('t', new FakeTransport(new Response(200, '<html>oops</html>')));

        $this->expectException(UnexpectedResponseException::class);
        $client->sms()->sendText('1', 'S', 'T');
    }

    public function testServerErrorWithoutJson(): void
    {
        $client = new SempicoClient('t', new FakeTransport(new Response(502, 'Bad Gateway')));

        $this->expectException(ApiException::class);
        $this->expectExceptionCode(502);
        $client->sms()->sendText('1', 'S', 'T');
    }

    public function testReplacementAllowed(): void
    {
        $transport = FakeTransport::json(200, ['12345678910' => [
            'status' => true,
            'error' => null,
            'replacing' => ['replacingContent' => 'Hello everybody!', 'replacingSender' => 'SMS', 'parts' => '1', 'MCC' => '310', 'MNC' => '0'],
        ]]);

        $result = (new SempicoClient('t', $transport))->sms()->checkReplacement('12345678910', 'SMS', 'Hello world!');

        self::assertSame('/replacement', $transport->lastPath());
        self::assertTrue($result->allowed);
        self::assertSame('Hello everybody!', $result->content);
        self::assertSame('SMS', $result->senderId);
        self::assertSame(1, $result->parts);
        self::assertSame('310', $result->mcc);
        self::assertSame('0', $result->mnc);
    }

    public function testReplacementRejectedIsAResult(): void
    {
        $transport = FakeTransport::json(400, ['12345678910' => ['status' => false, 'error' => 'no_client_price', 'replacing' => null]]);

        $result = (new SempicoClient('t', $transport))->sms()->checkReplacement('12345678910', 'SMS', 'Hi');

        self::assertFalse($result->allowed);
        self::assertSame('no_client_price', $result->error);
        self::assertNull($result->content);
    }

    public function testReplacementAuthErrorThrows(): void
    {
        $client = new SempicoClient('t', FakeTransport::json(401, ['error' => 'Incorrect token']));

        $this->expectException(AuthenticationException::class);
        $client->sms()->checkReplacement('1', 'S', 'T');
    }

    public function testTokenIsHiddenInDebugOutput(): void
    {
        $client = new SempicoClient('very-secret', new FakeTransport());

        self::assertStringNotContainsString('very-secret', print_r($client->config(), true));
    }
}
