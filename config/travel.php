<?php

return [

    /*
    | Akun Owner pertama yang dibuat oleh OwnerSeeder.
    */

    'owner' => [
        'name' => env('OWNER_NAME', 'Owner'),
        'email' => env('OWNER_EMAIL', 'owner@example.com'),
        'password' => env('OWNER_PASSWORD'),
    ],

];
