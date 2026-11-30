<?php

return [

    /*
    |--------------------------------------------------------------------------
    | PIN Kurir
    |--------------------------------------------------------------------------
    |
    | PIN 6 digit yang diminta saat kurir membuka surat jalan hasil scan QR
    | tanpa login. Dibaca lewat config (bukan env() langsung di controller)
    | supaya tetap terbaca setelah `php artisan config:cache`.
    |
    */

    'pin' => (string) env('APP_KURIR_PASSWORD', ''),

    /*
    | Berapa lama (menit) satu sesi browser tetap dianggap sudah lolos PIN.
    | Default 8 jam, kira-kira satu shift pengantaran.
    */

    'pin_ttl' => (int) env('APP_KURIR_PIN_TTL', 480),

];
