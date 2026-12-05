<?php
return [
    'app_name' => '溯源系统',
    'app_url' => getenv('APP_URL') ?: 'http://localhost:8080',
    'debug' => (getenv('APP_DEBUG') ?: '0') === '1',
    'timezone' => 'Asia/Shanghai',
    'session_lifetime' => 7200,
    // 溯源码校验用的签名盐：部署时通过环境变量覆盖，不要用仓库里的默认值。
    'code_secret_key' => getenv('CODE_SECRET_KEY') ?: 'change-me-in-production',
    'qr_code' => [
        'foreground_color' => '#1E3A8A',
        'background_color' => '#FFFFFF',
        'size' => 400,
        'quiet_zone' => 4,
        'error_correction' => 'M',
    ],
];