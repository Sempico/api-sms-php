<?php

declare(strict_types=1);

return [

    // Token created in the Sempico Web app.
    'token' => env('SEMPICO_TOKEN'),

    // Sender ID used when a message does not set one.
    'sender_id' => env('SEMPICO_SENDER_ID'),

    'base_uri' => env('SEMPICO_BASE_URI', 'https://api.sempico.solutions/'),

    // Seconds.
    'timeout' => (float) env('SEMPICO_TIMEOUT', 30),
    'connect_timeout' => (float) env('SEMPICO_CONNECT_TIMEOUT', 10),

    // Delivery reports (DLR).
    'webhook' => [
        // Register GET {path} that receives delivery reports and fires the DeliveryReportReceived event.
        'enabled' => (bool) env('SEMPICO_WEBHOOK_ENABLED', false),

        'path' => env('SEMPICO_WEBHOOK_PATH', 'sempico/dlr'),

        // Security key of the account. Sempico sends it in the API_KEY header.
        'api_key' => env('SEMPICO_WEBHOOK_KEY'),

        // Set to true when the confirmation mode is enabled for the account:
        // the answer will be the id_state of the report.
        'confirmation' => (bool) env('SEMPICO_WEBHOOK_CONFIRMATION', false),

        'middleware' => [],
    ],

];
