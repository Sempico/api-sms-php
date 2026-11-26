<?php

declare(strict_types=1);

namespace Sempico\Api\Yii2;

use Sempico\Api\Exception\InvalidWebhookException;
use Sempico\Api\Webhook\DeliveryReport;
use yii\base\Action;
use yii\base\InvalidConfigException;
use yii\di\Instance;
use yii\web\Request;
use yii\web\Response;

/**
 * Receives delivery reports.
 *
 *     public function actions(): array
 *     {
 *         return [
 *             'dlr' => [
 *                 'class' => \Sempico\Api\Yii2\DlrAction::class,
 *                 'onReport' => function (DeliveryReport $report) {
 *                     // update the status of the SMS
 *                 },
 *             ],
 *         ];
 *     }
 *
 * The report is also sent as the Sempico::EVENT_DELIVERY_REPORT event of the component.
 */
class DlrAction extends Action
{
    /** @var Sempico|string|array<string, mixed> */
    public Sempico|string|array $sempico = 'sempico';

    /** @var (callable(DeliveryReport): void)|null */
    public $onReport;

    public function run(): Response
    {
        $sempico = Instance::ensure($this->sempico, Sempico::class);

        $app = \Yii::$app;
        $request = $app?->getRequest();
        $response = $app?->getResponse();
        if (!$request instanceof Request || !$response instanceof Response) {
            throw new InvalidConfigException('DlrAction works only in a web application.');
        }

        $response->format = Response::FORMAT_RAW;
        $response->headers->set('Content-Type', 'text/plain; charset=utf-8');

        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[(string) $name] = array_values($values);
        }

        try {
            $report = $sempico->getDlrHandler()->parse($request->getQueryParams(), $headers);
        } catch (InvalidWebhookException $e) {
            $response->statusCode = $e->getCode() === 403 ? 403 : 400;
            $response->data = 'Bad request';

            return $response;
        }

        if ($this->onReport !== null) {
            ($this->onReport)($report);
        }
        $sempico->triggerDeliveryReport($report);

        $response->statusCode = 200;
        $response->data = $sempico->getDlrHandler()->responseBody($report);

        return $response;
    }
}
