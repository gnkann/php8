<?php

function sendSecurityHeaders(): void {
    // Додатковий шар проти XSS: інлайн-скрипти заборонені, дозволено лише свої файли
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
         . "frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
}

function startSecureSession(): void {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,   // cookie недоступна з JavaScript
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Екранування для виводу в HTML (захист від XSS)
function e(mixed $value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// ---------- CSRF ----------

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

// Токен приймається з форми або із заголовка X-CSRF-Token (для API)
function csrfIsValid(): bool {
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($stored) && $stored !== '' && hash_equals($stored, $sent);
}

// Для скриптів, що змінюють дані: лише POST + дійсний токен
function requirePostWithCsrf(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        header('Content-Type: text/plain; charset=utf-8');
        exit('Метод не підтримується. Використовуйте форму на сторінці.');
    }
    if (!csrfIsValid()) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Недійсний CSRF-токен');
    }
}

// ---------- Повідомлення між запитами ----------

function flash(string $type, string $message): void {
    $_SESSION['flash'][] = [$type, $message];
}

function takeFlash(): array {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}