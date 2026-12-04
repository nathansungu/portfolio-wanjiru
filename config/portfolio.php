<?php

return [

    /*
    | The single site owner. Seeded by OwnerSeeder; never created through
    | public registration.
    */
    'owner' => [
        'name' => env('OWNER_NAME', 'Wanjiru Kamau'),
        'email' => env('OWNER_EMAIL'),
        'password' => env('OWNER_PASSWORD'),
    ],

];
