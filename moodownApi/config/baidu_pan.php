<?php

return [
    // 开放平台应用凭证（控制台「应用详情」）
    'app_id' => getenv('BAIDU_PAN_APP_ID', ''),
    'app_key' => getenv('BAIDU_PAN_APP_KEY', ''),
    'secret_key' => getenv('BAIDU_PAN_SECRET_KEY', ''),
    // 分享 / 部分开放接口签名
    'sign_key' => getenv('BAIDU_PAN_SIGN_KEY', ''),
    'share_secret' => getenv('BAIDU_PAN_SHARE_SECRET', ''),
    // 须与开放平台「安全设置」中的授权回调地址一致
    'redirect_uri' => getenv('BAIDU_PAN_REDIRECT_URI', ''),
    // 授权完成后跳转的后台地址
    'admin_ui_url' => getenv('BAIDU_PAN_ADMIN_UI_URL', 'http://127.0.0.1:5173'),
    // 网盘应用目录前缀，最终路径形如 /apps/{app_folder}/resource/xxx.zip
    'app_folder' => getenv('BAIDU_PAN_APP_FOLDER', 'moodown'),
    'path_prefix' => getenv('BAIDU_PAN_PATH_PREFIX', 'resource'),
    'max_upload_kb' => (int)getenv('BAIDU_PAN_MAX_UPLOAD_KB', 2048000), // 默认约 2GB
    'allowed_ext' => array_values(array_filter(array_map(
        static fn($item) => strtolower(trim((string)$item)),
        explode(',', (string)getenv(
            'BAIDU_PAN_ALLOWED_EXT',
            'zip,rar,7z,tar,gz,iso,apk,exe,dmg,pkg,deb,rpm,msi,bin'
        ))
    ))),
    // access_token 提前多少秒刷新
    'refresh_skew_seconds' => (int)getenv('BAIDU_PAN_REFRESH_SKEW', 600),
];
