<?php
require_once __DIR__ . '/bootstrap.php';

requirePostWithCsrf();

$id = parseId($_POST['id'] ?? null);
$action = $_POST['action'] ?? '';

if ($id === null || !in_array($action, ['checkout', 'return'], true)) {
    flash('error', 'Некоректний запит');
    header('Location: index.php');
    exit;
}

$repo = new BookRepository(db());
$changed = $action === 'checkout' ? $repo->checkoutBook($id) : $repo->returnBook($id);

if ($changed) {
    flash('ok', $action === 'checkout' ? 'Книгу видано.' : 'Книгу повернуто.');
} else {
    flash('error', 'Статус не змінено: книги немає або вона вже в потрібному стані.');
}

header('Location: index.php');
exit;