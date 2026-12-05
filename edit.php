<?php
require_once __DIR__ . '/bootstrap.php';

$repo = new BookRepository(db());
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePostWithCsrf();

    $id = parseId($_POST['id'] ?? null);
    if ($id === null) {
        flash('error', 'Некоректний id');
        header('Location: index.php');
        exit;
    }

    [$data, $errors] = validateBookInput($_POST);

    if ($errors === []) {
        $changed = $repo->updateBook(
            $id,
            $data['title'],
            $data['author'],
            (int) $data['year'],
            $data['isbn'],
            $data['is_available']
        );
        flash('ok', $changed > 0 ? 'Зміни збережено.' : 'Змін не виявлено.');
        header('Location: index.php');
        exit;
    }

    // Є помилки: показуємо форму знову з введеними значеннями
    $book = ['id' => $id] + $data;
} else {
    $id = parseId($_GET['id'] ?? null);
    $book = $id === null ? null : $repo->findById($id);
    if ($book === null) {
        flash('error', 'Книгу не знайдено');
        header('Location: index.php');
        exit;
    }
}

$currentYear = (int) date('Y');
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Редагувати книгу</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Редагувати книгу</h1>

    <?php foreach ($errors as $error): ?>
        <p class="msg-error"><?= e($error) ?></p>
    <?php endforeach; ?>

    <form method="post" action="edit.php">
        <?= csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $book['id'] ?>">
        <label>Назва <input type="text" name="title" required maxlength="255" value="<?= e($book['title']) ?>"></label>
        <label>Автор <input type="text" name="author" required maxlength="255" value="<?= e($book['author']) ?>"></label>
        <label>Рік <input type="number" name="year" min="1450" max="<?= $currentYear ?>" required value="<?= e($book['year']) ?>"></label>
        <label>ISBN <input type="text" name="isbn" required pattern="\d{10}(\d{3})?" value="<?= e($book['isbn']) ?>"></label>
        <label><input type="checkbox" name="is_available" <?= $book['is_available'] ? 'checked' : '' ?>> Доступна</label>
        <button type="submit">Зберегти</button>
        <a href="index.php">Скасувати</a>
    </form>
</body>
</html>