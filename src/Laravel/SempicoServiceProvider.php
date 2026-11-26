<?php

declare(strict_types=1);

namespace Sempico\Api\Laravel;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sempico\Api\Config;
use Sempico\Api\Laravel\Http\DlrController;
use Sempico\Api\Laravel\Notifications\SempicoChannel;
use Sempico\Api\SempicoClient;
use Sempico\Api\Sms\SmsService;
use Sempico\Api\Webhook\DlrHandler;

final class SempicoServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/sempico.php', 'sempico');

        $this->app->singleton(SempicoClient::class, static function (Application $app): SempicoClient {
            $config = self::config($app);

            $token = self::string($config, 'sempico.token');
            if ($token === null) {
                throw new \RuntimeException('Sempico token is not set. Add SEMPICO_TOKEN to .env.');
            }

            return new SempicoClient(new Config(
                token: $token,
                baseUri: self::string($config, 'sempico.base_uri') ?? Config::DEFAULT_BASE_URI,
                timeout: self::float($config, 'sempico.timeout', 30.0),
                connectTimeout: self::float($config, 'sempico.connect_timeout', 10.0),
            ));
        });
        $this->app->alias(SempicoClient::class, 'sempico');

        $this->app->bind(SmsService::class, static fn(Application $app): SmsService => $app->make(SempicoClient::class)->sms());

        $this->app->singleton(DlrHandler::class, static function (Application $app): DlrHandler {
            $config = self::config($app);

            return new DlrHandler(
                apiKey: self::string($config, 'sempico.webhook.api_key'),
                confirmationMode: (bool) $config->get('sempico.webhook.confirmation', false),
            );
        });

        $this->app->singleton(SempicoChannel::class, static fn(Application $app): SempicoChannel => new SempicoChannel(
            $app->make(SempicoClient::class),
            self::string(self::config($app), 'sempico.sender_id'),
        ));
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__ . '/../../config/sempico.php' => $this->app->configPath('sempico.php'),
            ], 'sempico-config');
        }

        Notification::resolved(static function (ChannelManager $channels): void {
            $channels->extend('sempico', fn(Application $app): SempicoChannel => $app->make(SempicoChannel::class));
        });

        $config = self::config($this->app);

        if ((bool) $config->get('sempico.webhook.enabled', false)) {
            $middleware = $config->get('sempico.webhook.middleware', []);

            Route::get(self::string($config, 'sempico.webhook.path') ?? 'sempico/dlr', DlrController::class)
                ->middleware(\is_array($middleware) ? array_values(array_filter($middleware, 'is_string')) : [])
                ->name('sempico.dlr');
        }
    }

    private static function config(Application $app): Repository
    {
        return $app->make(Repository::class);
    }

    private static function string(Repository $config, string $key): ?string
    {
        $value = $config->get($key);

        return \is_scalar($value) && (string) $value !== '' ? (string) $value : null;
    }

    private static function float(Repository $config, string $key, float $default): float
    {
        $value = $config->get($key);

        return is_numeric($value) ? (float) $value : $default;
    }
}
