<?php
require_once __DIR__ . '/bootstrap.php';

requirePostWithCsrf();

[$data, $errors] = validateBookInput($_POST);

if ($errors !== []) {
    flash('error', implode('; ', $errors));
    $_SESSION['old'] = $data; // щоб не вводити все заново
    header('Location: index.php');
    exit;
}

$repo = new BookRepository(db());
$newId = $repo->addBook(
    $data['title'],
    $data['author'],
    (int) $data['year'],
    $data['isbn'],
    $data['is_available']
);

flash('ok', "Книгу додано (id $newId).");
header('Location: index.php');
exit;