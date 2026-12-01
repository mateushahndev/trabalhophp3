<?php

declare(strict_types=1);

use Illuminate\Database\Connectors\Threads;

return [

    /*
    |--------------------------------------------------------------------------
    | Conexões de banco de dados (PostgreSQL = padrão histórico desta app)
    |--------------------------------------------------------------------------
    */

    'default' => env('DB_CONNECTION', 'pgsql'),

    'connections' => [

        'pgsql' => [
            'driver' => 'pgsql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', 'localhost'),
            'port' => env('DB_PORT', '5432'),
            'database' => env('DB_DATABASE', 'opcoes_b3'),
            'username' => env('DB_USERNAME', 'opcoes_user'),
            'password' => env('DB_PASSWORD', ''),
            'charset' => env('DB_CHARSET', 'utf8'),
            'prefix' => '',
            'prefix_indexes' => true,
            'search_path' => 'public',
            'sslmode' => env('DB_SSLMODE', 'prefer'),
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Migrações: tabela e diretório usados pelo `php artisan migrate`.
    |--------------------------------------------------------------------------
    */

    'migrations' => [
        'table' => env('DB_MIGRATIONS_TABLE', 'migrations'),
    ],

];
