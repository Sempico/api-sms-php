<?php

declare(strict_types=1);

namespace Sempico\Api\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sempico\Api\Enum\DeliveryState;
use Sempico\Api\Exception\InvalidWebhookException;
use Sempico\Api\Webhook\DlrHandler;

final class DlrHandlerTest extends TestCase
{
    public function testParsesReport(): void
    {
        $report = (new DlrHandler())->parse(['id_state' => '1855153903', 'state' => 'DELIVRD', 'time' => '1764150000']);

        self::assertSame(1855153903, $report->idState);
        self::assertSame(DeliveryState::Delivered, $report->state);
        self::assertTrue($report->isDelivered());
        self::assertTrue($report->isFinal());
        self::assertNull($report->errorCode);
        self::assertSame('2025-11-26', $report->time()?->format('Y-m-d'));
    }

    public function testErrorAndHlr(): void
    {
        $report = (new DlrHandler())->parse([
            'id_state' => '5', 'state' => 'UNDELIV', 'error' => '17', 'time' => '2026-11-26 10:00:00',
            'hlr' => ['mcc' => '255', 'mnc' => '01'],
        ]);

        self::assertSame(DeliveryState::Undelivered, $report->state);
        self::assertSame(17, $report->errorCode);
        self::assertSame(['mcc' => '255', 'mnc' => '01'], $report->hlr);
        self::assertSame('10:00', $report->time()?->format('H:i'));
    }

    public function testEnrouteIsNotFinal(): void
    {
        self::assertFalse((new DlrHandler())->parse(['id_state' => '1', 'state' => 'ENROUTE'])->isFinal());
    }

    public function testUnknownStateIsKept(): void
    {
        $report = (new DlrHandler())->parse(['id_state' => '1', 'state' => 'REJECTD']);

        self::assertNull($report->state);
        self::assertSame('REJECTD', $report->rawState);
    }

    public function testApiKeyIsChecked(): void
    {
        $handler = new DlrHandler('key-1');
        $query = ['id_state' => '1', 'state' => 'DELIVRD'];

        self::assertSame(1, $handler->parse($query, ['API_KEY' => 'key-1'])->idState);
        self::assertSame(1, $handler->parse($query, ['api-key' => ['key-1']])->idState);
        self::assertSame(1, $handler->parse($query, ['HTTP_API_KEY' => 'key-1'])->idState);

        $this->expectException(InvalidWebhookException::class);
        $this->expectExceptionCode(403);
        $handler->parse($query, ['API_KEY' => 'wrong']);
    }

    public function testMissingApiKey(): void
    {
        $this->expectException(InvalidWebhookException::class);
        (new DlrHandler('key-1'))->parse(['id_state' => '1', 'state' => 'DELIVRD']);
    }

    public function testInvalidIdState(): void
    {
        $this->expectException(InvalidWebhookException::class);
        (new DlrHandler())->parse(['id_state' => 'abc', 'state' => 'DELIVRD']);
    }

    public function testConfirmationModeAnswer(): void
    {
        $report = (new DlrHandler())->parse(['id_state' => '42', 'state' => 'DELIVRD']);

        self::assertSame('OK', (new DlrHandler())->responseBody($report));
        self::assertSame('42', (new DlrHandler(null, true))->responseBody($report));
    }
}
