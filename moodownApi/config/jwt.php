<?php

return [
    'secret' => getenv('JWT_SECRET', 'moodown-change-me'),
    'algo' => getenv('JWT_ALGO', 'HS256'),
    'admin_ttl' => (int)getenv('JWT_ADMIN_TTL', 7200),
    'admin_refresh_ttl' => (int)getenv('JWT_ADMIN_REFRESH_TTL', 604800),
    'user_ttl' => (int)getenv('JWT_USER_TTL', 7200),
    'user_refresh_ttl' => (int)getenv('JWT_USER_REFRESH_TTL', 2592000),
];
