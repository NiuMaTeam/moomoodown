<?php

return [
    'access_key' => getenv('QINIU_ACCESS_KEY', ''),
    'secret_key' => getenv('QINIU_SECRET_KEY', ''),
    'bucket' => getenv('QINIU_BUCKET', ''),
    'domain' => getenv('QINIU_DOMAIN', ''),
    'prefix' => getenv('QINIU_PREFIX', 'upload/'),
    'upload_token_expire' => (int)getenv('QINIU_TOKEN_EXPIRE', 3600),
    'max_upload_kb' => (int)getenv('QINIU_MAX_UPLOAD_KB', 10240),
    'allowed_ext' => array_values(array_filter(array_map(
        static fn($item) => strtolower(trim((string)$item)),
        explode(',', (string)getenv('QINIU_ALLOWED_EXT', 'jpg,jpeg,png,gif,webp'))
    ))),
];
