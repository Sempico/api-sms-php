<?php

declare(strict_types=1);

namespace Sempico\Api\Tests\Laravel;

use Illuminate\Notifications\Notifiable;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification as NotificationFacade;
use Orchestra\Testbench\TestCase;
use Sempico\Api\Config;
use Sempico\Api\Laravel\Events\DeliveryReportReceived;
use Sempico\Api\Laravel\Facades\Sempico;
use Sempico\Api\Laravel\Notifications\SempicoMessage;
use Sempico\Api\Laravel\SempicoServiceProvider;
use Sempico\Api\SempicoClient;
use Sempico\Api\Tests\FakeTransport;

final class LaravelTest extends TestCase
{
    private FakeTransport $transport;

    protected function getPackageProviders($app): array
    {
        return [SempicoServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Sempico' => Sempico::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('sempico.token', 'laravel-token');
        $app['config']->set('sempico.sender_id', 'DefaultSender');
        $app['config']->set('sempico.webhook.enabled', true);
        $app['config']->set('sempico.webhook.api_key', 'hook-key');
        $app['config']->set('sempico.webhook.confirmation', true);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->transport = FakeTransport::json(200, ['380501234567' => 777]);
        $this->app->instance(SempicoClient::class, new SempicoClient(new Config('laravel-token'), $this->transport));
    }

    public function testClientIsBuiltFromConfig(): void
    {
        $this->app->forgetInstance(SempicoClient::class);
        $client = $this->app->make(SempicoClient::class);

        self::assertSame('laravel-token', $client->config()->token);
        self::assertSame($client, $this->app->make('sempico'));
    }

    public function testFacade(): void
    {
        $result = Sempico::sms()->sendText('380501234567', 'S', 'Hi');

        self::assertSame(777, $result->idState());
    }

    public function testNotificationChannel(): void
    {
        $user = new class {
            use Notifiable;

            public string $phone = '380501234567';
        };

        $user->notify(new class extends Notification {
            public function via(object $notifiable): array
            {
                return ['sempico'];
            }

            public function toSempico(object $notifiable): SempicoMessage
            {
                return SempicoMessage::create('Your code: 1234');
            }
        });

        $query = $this->transport->lastQuery();
        self::assertSame('380501234567', $query['phone']);
        self::assertSame('DefaultSender', $query['senderID']);
        self::assertSame('Your code: 1234', $query['text']);
    }

    public function testOnDemandNotification(): void
    {
        NotificationFacade::route('sempico', '380501234567')->notify(new class extends Notification {
            public function via(object $notifiable): array
            {
                return ['sempico'];
            }

            public function toSempico(object $notifiable): string
            {
                return 'Plain text';
            }
        });

        self::assertSame('Plain text', $this->transport->lastQuery()['text']);
    }

    public function testDlrRoute(): void
    {
        Event::fake([DeliveryReportReceived::class]);

        $this->get('/sempico/dlr?id_state=99&state=DELIVRD&time=1764150000', ['API_KEY' => 'hook-key'])
            ->assertOk()
            ->assertSeeText('99');

        Event::assertDispatched(DeliveryReportReceived::class, static fn(DeliveryReportReceived $e): bool => $e->report->idState === 99 && $e->report->isDelivered());
    }

    public function testDlrRouteRejectsWrongKey(): void
    {
        Event::fake([DeliveryReportReceived::class]);

        $this->get('/sempico/dlr?id_state=99&state=DELIVRD', ['API_KEY' => 'wrong'])->assertForbidden();
        $this->get('/sempico/dlr?state=DELIVRD', ['API_KEY' => 'hook-key'])->assertStatus(400);

        Event::assertNotDispatched(DeliveryReportReceived::class);
    }
}
