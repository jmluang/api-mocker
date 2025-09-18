<?php

declare(strict_types=1);

return [
    'path' => 'api-mocker',
    'middleware' => ['web', 'auth'],
    'menu' => [
        ['label' => 'Scenarios', 'href' => '/api-mocker/scenarios'],
        ['label' => 'Runs', 'href' => '/api-mocker/runs'],
        ['label' => 'Export', 'href' => '/api-mocker/export', 'disabled' => true],
    ],
    'database' => [
        'connection' => env('APIMOCKER_CONNECTION'),
    ],
    'faker_locale' => env('APIMOCKER_FAKER_LOCALE', 'en_US'),
];
