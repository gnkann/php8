<?php
require_once __DIR__ . '/bootstrap.php';

$repo = new BookRepository(db());

$authorFilter  = is_string($_GET['author'] ?? null) ? trim($_GET['author']) : '';
$onlyAvailable = isset($_GET['available']);

if ($authorFilter !== '') {
    $books = $repo->findByAuthor($authorFilter);
    if ($onlyAvailable) {
        $books = array_values(array_filter($books, fn(array $b) => (bool) $b['is_available']));
    }
} elseif ($onlyAvailable) {
    $books = $repo->listAvailable();
} else {
    $books = $repo->getAll();
}

$flashes = takeFlash();
$old = $_SESSION['old'] ?? [];
unset($_SESSION['old']);
$addChecked = $old === [] || !empty($old['is_available']);
$currentYear = (int) date('Y');
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Бібліотека F1</title>
    <link rel="stylesheet" href="style.css">
    <script src="app.js" defer></script>
</head>
<body>
    <h1>🏎️ Бібліотека книг про Формулу-1</h1>

    <?php foreach ($flashes as [$type, $message]): ?>
        <p class="<?= $type === 'ok' ? 'msg-ok' : 'msg-error' ?>"><?= e($message) ?></p>
    <?php endforeach; ?>

    <h2>Фільтри</h2>
    <form method="get" action="index.php">
        <input type="text" name="author" placeholder="Автор (точна назва)" value="<?= e($authorFilter) ?>">
        <label><input type="checkbox" name="available" <?= $onlyAvailable ? 'checked' : '' ?>> Лише доступні</label>
        <button type="submit">Застосувати</button>
        <a href="index.php">Скинути</a>
    </form>

    <h2>Список книг (<?= count($books) ?>)</h2>
    <table>
        <tr>
            <th>ID</th><th>Назва</th><th>Автор</th><th>Рік</th><th>ISBN</th><th>Статус</th><th>Дії</th>
        </tr>
        <?php foreach ($books as $book): ?>
            <?php $available = (bool) $book['is_available']; ?>
            <tr>
                <td><?= (int) $book['id'] ?></td>
                <td><?= e($book['title']) ?></td>
                <td><?= e($book['author']) ?></td>
                <td><?= (int) $book['year'] ?></td>
                <td><?= e($book['isbn']) ?></td>
                <td class="<?= $available ? '' : 'status-out' ?>"><?= $available ? 'Доступна' : 'Видана' ?></td>
                <td>
                    <a href="edit.php?id=<?= (int) $book['id'] ?>">Редагувати</a>

                    <form class="inline" method="post" action="availability.php">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                        <input type="hidden" name="action" value="<?= $available ? 'checkout' : 'return' ?>">
                        <button type="submit"><?= $available ? 'Видати' : 'Повернути' ?></button>
                    </form>

                    <form class="inline" method="post" action="delete.php" data-confirm="Видалити цю книгу?">
                        <?= csrfField() ?>
                        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
                        <button type="submit">Видалити</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </table>

    <h2>Додати книгу</h2>
    <form method="post" action="add.php">
        <?= csrfField() ?>
        <label>Назва <input type="text" name="title" required maxlength="255" value="<?= e($old['title'] ?? '') ?>"></label>
        <label>Автор <input type="text" name="author" required maxlength="255" value="<?= e($old['author'] ?? '') ?>"></label>
        <label>Рік <input type="number" name="year" min="1450" max="<?= $currentYear ?>" required value="<?= e($old['year'] ?? '') ?>"></label>
        <label>ISBN (10 або 13 цифр) <input type="text" name="isbn" required pattern="\d{10}(\d{3})?" value="<?= e($old['isbn'] ?? '') ?>"></label>
        <label><input type="checkbox" name="is_available" <?= $addChecked ? 'checked' : '' ?>> Доступна</label>
        <button type="submit">Додати</button>
    </form>
</body>
</html>