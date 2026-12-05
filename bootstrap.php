<?php

error_reporting(E_ALL);
ini_set('display_errors', '0');   // користувач не бачить помилок PHP
ini_set('log_errors', '1');       // деталі йдуть у лог (термінал із php -S)

require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/validation.php';
require_once __DIR__ . '/classes/BookRepository.php';
require_once __DIR__ . '/db.php';

sendSecurityHeaders();
startSecureSession();

set_exception_handler(function (Throwable $e): void {
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));

    if (!headers_sent()) {
        http_response_code(500);
    }

    if (defined('API_MODE')) {
        if (!headers_sent()) {
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode(
            ['success' => false, 'error' => 'Внутрішня помилка сервера'],
            JSON_UNESCAPED_UNICODE
        );
    } else {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
        }
        echo '<!DOCTYPE html><html lang="uk"><head><meta charset="UTF-8"><title>Помилка</title></head>'
           . '<body><h1>Щось пішло не так</h1><p>Спробуйте пізніше. Ми вже знаємо про проблему.</p>'
           . '<p><a href="index.php">На головну</a></p></body></html>';
    }
});