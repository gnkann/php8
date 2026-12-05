<?php
/*
 * API бібліотеки книг про Формулу-1 (практична №8, варіант 1)
 *
 *  GET  api.php?resource=csrf                     -> 200, токен (+ cookie сесії)
 *  GET  api.php?resource=books                    -> 200, список
 *  GET  api.php?resource=books&id=N               -> 200 | 400 | 404
 *  GET  api.php?resource=books&author=ІМ'Я        -> 200, книги автора | 400
 *  GET  api.php?resource=books&available=1        -> 200, доступні (кеш 30 с) | 400
 *  POST api.php?resource=books                    -> 201 | 400 | 403
 *  POST api.php?resource=books&action=checkout&id=N -> 200 | 400 | 403 | 404 | 409
 *  Усі POST потребують CSRF-токен: заголовок X-CSRF-Token або поле csrf_token.
 *  Інші методи для books -> 405; інший resource -> 404
 *
 *  Формат: {"success": true, "data": ...} | {"success": false, "error": "...", "fields": {...}}
 */

define('API_MODE', true);
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/bootstrap.php';

function respond(int $status, array $payload): never {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function success(int $status, mixed $data): never {
    respond($status, ['success' => true, 'data' => $data]);
}

function fail(int $status, string $error, array $fields = []): never {
    $payload = ['success' => false, 'error' => $error];
    if ($fields !== []) {
        $payload['fields'] = $fields;
    }
    respond($status, $payload);
}

function formatBook(array $book): array {
    return [
        'id'           => (int) $book['id'],
        'title'        => $book['title'],
        'author'       => $book['author'],
        'year'         => (int) $book['year'],
        'isbn'         => $book['isbn'],
        'is_available' => (bool) $book['is_available'],
    ];
}

// Читає дані з форми ($_POST) або з JSON-тіла запиту
function readInput(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

    if (stripos($contentType, 'application/json') !== false) {
        $decoded = json_decode(file_get_contents('php://input'), true);
        if (!is_array($decoded)) {
            fail(400, 'Тіло запиту має бути коректним JSON-об\'єктом');
        }
        $input = $decoded;
    } else {
        $input = $_POST;
    }

    $clean = [];
    foreach (['title', 'author', 'year', 'isbn'] as $field) {
        $value = $input[$field] ?? null;
        $clean[$field] = is_scalar($value) ? (string) $value : '';
    }

    // is_available за замовчуванням true
    if (filter_var($input['is_available'] ?? true, FILTER_VALIDATE_BOOLEAN)) {
        $clean['is_available'] = '1';
    }

    return $clean;
}

function listBooks(BookRepository $repo): never {
    success(200, array_map('formatBook', $repo->getAll()));
}

function listByAuthor(BookRepository $repo, mixed $rawAuthor): never {
    $author = is_string($rawAuthor) ? trim($rawAuthor) : '';
    if ($author === '') {
        fail(400, 'Параметр author не може бути порожнім', ['author' => 'Некоректний автор']);
    }
    success(200, array_map('formatBook', $repo->findByAuthor($author)));
}

function listAvailableBooks(BookRepository $repo, mixed $rawAvailable): never {
    if ($rawAvailable !== '1') {
        fail(400, 'Параметр available може мати лише значення 1', ['available' => 'Некоректне значення']);
    }
    success(200, array_map('formatBook', $repo->listAvailable()));
}

function getBook(BookRepository $repo, mixed $rawId): never {
    $id = parseId($rawId);
    if ($id === null) {
        fail(400, 'Параметр id має бути додатним цілим числом', ['id' => 'Некоректний id']);
    }
    $book = $repo->findById($id);
    if ($book === null) {
        fail(404, "Книгу з id $id не знайдено");
    }
    success(200, formatBook($book));
}

function createBook(BookRepository $repo): never {
    [$data, $errors] = validateBookInput(readInput());
    if ($errors !== []) {
        fail(400, 'Некоректні або відсутні поля', $errors);
    }

    $newId = $repo->addBook(
        $data['title'],
        $data['author'],
        (int) $data['year'],
        $data['isbn'],
        $data['is_available']
    );
    success(201, formatBook($repo->findById($newId)));
}

function checkoutBook(BookRepository $repo, mixed $rawId): never {
    $id = parseId($rawId);
    if ($id === null) {
        fail(400, 'Для checkout потрібен параметр id (додатне ціле число)', ['id' => 'Некоректний id']);
    }
    if ($repo->findById($id) === null) {
        fail(404, "Книгу з id $id не знайдено");
    }
    if (!$repo->checkoutBook($id)) {
        fail(409, "Книга з id $id уже видана");
    }
    success(200, formatBook($repo->findById($id)));
}

// ---------- Маршрутизація ----------

$method    = $_SERVER['REQUEST_METHOD'];
$resource  = $_GET['resource'] ?? null;
$action    = $_GET['action'] ?? null;
$id        = $_GET['id'] ?? null;
$author    = $_GET['author'] ?? null;
$available = $_GET['available'] ?? null;

if ($resource === 'csrf') {
    if ($method !== 'GET') {
        header('Allow: GET');
        fail(405, "Метод $method не підтримується для ресурсу csrf");
    }
    success(200, ['csrf_token' => csrfToken()]);
}

if ($resource !== 'books') {
    fail(404, 'Невідомий ресурс. Доступно: resource=books, resource=csrf');
}

$repo = new BookRepository(db());

if ($method === 'GET') {
    if ($id !== null) {
        getBook($repo, $id);
    }
    if ($author !== null) {
        listByAuthor($repo, $author);
    }
    if ($available !== null) {
        listAvailableBooks($repo, $available);
    }
    listBooks($repo);
} elseif ($method === 'POST') {
    if (!csrfIsValid()) {
        fail(403, 'Недійсний або відсутній CSRF-токен');
    }
    if ($action === null) {
        createBook($repo);
    } elseif ($action === 'checkout') {
        checkoutBook($repo, $id);
    } else {
        fail(400, 'Невідома дія. Доступно: action=checkout', ['action' => 'Невідома дія']);
    }
} else {
    header('Allow: GET, POST');
    fail(405, "Метод $method не підтримується для ресурсу books");
}