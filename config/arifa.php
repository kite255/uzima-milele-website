<?php
return [
    'enabled' => env('ARIFA_ENABLED', false),
    'send' => env('ARIFA_SEND', false),
    'project' => env('ARIFA_PRODUCTION_PROJECT', ''),
    'credentials' => env('ARIFA_CREDENTIALS_FILE'),
    'time' => env('ARIFA_DEVOTION_TIME', '06:00'),
];
