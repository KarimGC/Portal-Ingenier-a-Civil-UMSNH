<?php

declare(strict_types=1);

define('APP_NAME', 'Aula Estructuras');
define('APP_MAX_PDF_BYTES', 10000000); // 10 000 000 bytes
define('APP_PAGE_SIZE', 9);
define('APP_STORAGE_DIR', __DIR__ . '/../storage');
define('APP_TMP_DIR', __DIR__ . '/../storage/tmp');

if (session_status() === PHP_SESSION_NONE) {
    $forwardedProto = strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? null) == 443)
        || $forwardedProto === 'https';

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
