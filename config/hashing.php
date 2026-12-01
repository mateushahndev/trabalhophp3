<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Algoritmo de hashing (bcrypt — os hashes do seed são $2y$12$...).
    |--------------------------------------------------------------------------
    */

    'driver' => env('HASH_DRIVER', 'bcrypt'),

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        // Checa o texto em claro sempre que for possível (PHP >= 8.3).
        'verify' => filter_var(env('HASH_VERIFY', true), FILTER_VALIDATE_BOOLEAN),
    ],

    // Drivers argon não usados, mas o HashManager lê este array se alguém mudar o driver.
    'argon' => [
        'memory_cost' => null,
        'time_cost' => null,
        'threads' => null,
        'verify' => true,
    ],

];
