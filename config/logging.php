<?php

declare(strict_types=1);

use Monolog\Handler\NullHandler;

return [

    /*
    |--------------------------------------------------------------------------
    | Canais de log da aplicação Opções B3.
    |--------------------------------------------------------------------------
    */

    'default' => env('LOG_CHANNEL', 'stack'),

    'channels' => [

        'stack' => [
            'driver' => 'stack',
            'channels' => ['single'],
        ],

        'single' => [
            'driver' => 'single',
            'path' => storage_path('logs/opcoes_b3.log'),
            'level' => env('LOG_LEVEL', 'debug'),
        ],

        'daily' => [
            'driver' => 'daily',
            'path' => storage_path('logs/opcoes_b3.log'),
            'level' => env('LOG_LEVEL', 'debug'),
            'days' => 7,
        ],

        'null' => [
            'driver' => 'monolog',
            'handler' => NullHandler::class,
        ],

    ],

];
