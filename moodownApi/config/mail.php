<?php

return [
    'mailer' => getenv('MAIL_MAILER', 'log'),
    'host' => getenv('MAIL_HOST', 'smtp.example.com'),
    'port' => (int)getenv('MAIL_PORT', 465),
    'username' => getenv('MAIL_USERNAME', ''),
    'password' => getenv('MAIL_PASSWORD', ''),
    'encryption' => getenv('MAIL_ENCRYPTION', 'ssl'), // ssl|tls|空
    'from_address' => getenv('MAIL_FROM_ADDRESS', 'noreply@moodown.local'),
    'from_name' => getenv('MAIL_FROM_NAME', 'MOODOWN'),
];
