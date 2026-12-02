<?php

return [
    'name' => env('INITIAL_ADMIN_NAME', 'Municipal Administrator'),
    'email' => env('INITIAL_ADMIN_EMAIL', 'admin@munialert.test'),
    'password' => env('INITIAL_ADMIN_PASSWORD'),
    'local_password_only' => env('INITIAL_ADMIN_LOCAL_PASSWORD_ONLY', false),
];
