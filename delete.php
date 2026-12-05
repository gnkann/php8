<?php
require_once __DIR__ . '/bootstrap.php';

requirePostWithCsrf();

$id = parseId($_POST['id'] ?? null);
if ($id === null) {
    flash('error', 'Некоректний id');
} else {
    $repo = new BookRepository(db());
    $deleted = $repo->deleteBook($id);
    flash($deleted > 0 ? 'ok' : 'error', $deleted > 0 ? 'Книгу видалено.' : 'Книгу не знайдено.');
}

header('Location: index.php');
exit;