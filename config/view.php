<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Views Blade e cache de compilação (storage/framework/views).
    |--------------------------------------------------------------------------
    */

    'paths' => [
        resource_path('views'),
    ],

    'compiled' => env(
        'VIEW_COMPILED_PATH',
        realpath(storage_path('framework/views')),
    ),

];
