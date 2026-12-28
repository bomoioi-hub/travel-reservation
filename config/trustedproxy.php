<?php

return [

    /*
    | Mempercayai semua proxy membuat header X-Forwarded-For dapat dipalsukan,
    | sehingga pembatasan percobaan login per IP bisa dilewati. Karena itu
    | nilai '*' hanya menjadi bawaan di lingkungan lokal.
    */

    'proxies' => env('TRUSTED_PROXIES', env('APP_ENV') === 'local' ? '*' : null),

];
