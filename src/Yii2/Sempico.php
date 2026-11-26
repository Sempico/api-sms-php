<?php

declare(strict_types=1);

namespace Sempico\Api\Yii2;

use Sempico\Api\Config;
use Sempico\Api\SempicoClient;
use Sempico\Api\Sms\SendRequest;
use Sempico\Api\Sms\SendResult;
use Sempico\Api\Sms\SmsService;
use Sempico\Api\Webhook\DeliveryReport;
use Sempico\Api\Webhook\DlrHandler;
use yii\base\Component;
use yii\base\InvalidConfigException;

/**
 * Yii2 application component.
 *
 *     'components' => [
 *         'sempico' => [
 *             'class' => \Sempico\Api\Yii2\Sempico::class,
 *             'token' => $_ENV['SEMPICO_TOKEN'],
 *             'senderId' => 'MyShop',
 *         ],
 *     ],
 *
 *     Yii::$app->sempico->send('380501234567', 'Hello!');
 */
class Sempico extends Component
{
    /** Fired by DlrAction for every delivery report. */
    public const EVENT_DELIVERY_REPORT = 'deliveryReport';

    public ?string $token = null;

    /** Sender ID used when send() gets none. */
    public ?string $senderId = null;

    public string $baseUri = Config::DEFAULT_BASE_URI;
    public float $timeout = 30.0;
    public float $connectTimeout = 10.0;

    /** Security key of the account, sent by Sempico in the API_KEY header of delivery reports. */
    public ?string $webhookApiKey = null;

    /** True when the confirmation mode of delivery reports is enabled for the account. */
    public bool $webhookConfirmation = false;

    private ?SempicoClient $client = null;
    private ?DlrHandler $dlrHandler = null;

    public function getClient(): SempicoClient
    {
        if ($this->client === null) {
            if ($this->token === null || $this->token === '') {
                throw new InvalidConfigException('Sempico::$token must be set.');
            }

            $this->client = new SempicoClient(new Config($this->token, $this->baseUri, $this->timeout, $this->connectTimeout));
        }

        return $this->client;
    }

    /**
     * For tests: use a client with a fake transport.
     */
    public function setClient(SempicoClient $client): void
    {
        $this->client = $client;
    }

    public function getSms(): SmsService
    {
        return $this->getClient()->sms();
    }

    /**
     * Sends an SMS text, or a ready SendRequest.
     */
    public function send(string|SendRequest $phoneOrRequest, ?string $text = null, ?string $senderId = null): SendResult
    {
        if ($phoneOrRequest instanceof SendRequest) {
            return $this->getSms()->send($phoneOrRequest);
        }

        $senderId ??= $this->senderId;
        if ($senderId === null || $senderId === '' || $text === null) {
            throw new InvalidConfigException('Sempico::send() needs a text and a sender ID (argument or Sempico::$senderId).');
        }

        return $this->getSms()->send(SendRequest::create($phoneOrRequest, $senderId, $text));
    }

    public function getDlrHandler(): DlrHandler
    {
        return $this->dlrHandler ??= new DlrHandler(
            $this->webhookApiKey !== '' ? $this->webhookApiKey : null,
            $this->webhookConfirmation,
        );
    }

    /**
     * @internal Called by DlrAction.
     */
    public function triggerDeliveryReport(DeliveryReport $report): void
    {
        $this->trigger(self::EVENT_DELIVERY_REPORT, new DeliveryReportEvent(['report' => $report]));
    }
}
