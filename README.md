# Практична робота №8. Безпека PHP-застосунку

Варіант 1: Бібліотека (книги про Формулу-1). Фінальний практикум.
Аудит проведено по практичних №1–7 (папки `php1`–`php7`), виправлення зібрано в єдиному застосунку `php8`
(сторінки + API + фільтри + кеш).

## Запуск
1. Створити базу й таблицю: виконати `schema.sql` (MySQL Workbench: File → Open SQL Script → ⚡).
2. Скопіювати `config.example.php` у `config.php` і вказати пароль до бази (`config.php` не потрапляє в git).
3. `php -S 127.0.0.1:8000` і відкрити http://127.0.0.1:8000

## Зв'язок із попередніми практичними
| № | Що увійшло в `php8` |
|---|---|
| 1–3 | Статуси «Доступна/Видана», серверна валідація (`lib/validation.php`), клас-сутність |
| 4 | `BookRepository` з повним CRUD через PDO, форми додавання/редагування/видалення |
| 5 | JSON-відповіді API, перевірка id і вхідних даних |
| 6 | `api.php`: GET, POST, `action=checkout`, коди 200/201/400/404/405/409 |
| 7 | Індекс на `author` (`schema.sql`), кеш `listAvailable()` зі скиданням при змінах |

## Звіт про аудит

| Клас | Payload / перевірка | До | Виправлення | Після |
|---|---|---|---|---|
| SQL-ін'єкція | `' OR '1'='1` у фільтрі автора; `'; DROP TABLE books;--` | Не вразливо: усі запити через `prepare()/execute()`, у коді немає конкатенації `$_GET/$_POST` у SQL | Додатково `ATTR_EMULATE_PREPARES=false` (нативні підготовлені запити) | Порожній список, таблиця ціла |
| XSS | `<script>alert(1)</script>`, `<img src=x onerror=alert(1)>` у `title`/`author` | Не вразливо: список і форма редагування виводили через `htmlspecialchars()`, AJAX-версія (php5) через `textContent` | `e()` з `ENT_QUOTES`, CSP без інлайн-скриптів, `nosniff` | Payload показується як текст, `alert` не спливає |
| CSRF | Сторінка `attack/index.html` на іншому порту | **Вразливо**: `delete.php` (php4) і `api.php?action=checkout` (php6) виконували дію без токена | Токен у сесії, `hash_equals`, 403 при відсутності/невірному токені | 403, книги не змінюються |
| Видалення через GET | `GET /delete.php?id=1` | Не вразливо: видалення було POST із `confirm()` | `405` + заголовок `Allow: POST`, POST ще й з токеном | 405 |
| Помилки | Неправильний пароль у `config.php` | **Вразливо**: `display_errors=1` показував стек із шляхами до файлів (скриншот php4) | `display_errors=0`, `error_log()`, загальне повідомлення | Сторінка «Щось пішло не так», деталі лише в терміналі |
| Валідація | `title` із 300 символів, прямий запит без полів | **Вразливо**: немає ліміту довжини, MySQL кидав виняток (500) | Ліміти 255, `strlen(year) ≤ 4`, regex з `/D` | 400 з описом поля |
| Типи | `id[]=5` у `delete.php` | **Вразливо**: `(int)['5']` дорівнює 1, видалялась книга id=1 | `parseId()`: лише рядок із цифр | Повідомлення «Некоректний id» |

### Код: до і після

CSRF (php4 `delete.php`, до):
```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $repo->deleteBook((int) ($_POST['id'] ?? 0));
}
```
Після (`lib/security.php`, `delete.php`):
```php
function csrfIsValid(): bool {
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = $_SESSION['csrf_token'] ?? '';
    return is_string($sent) && is_string($stored) && $stored !== '' && hash_equals($stored, $sent);
}
requirePostWithCsrf(); // 405 для не-POST, 403 для недійсного токена
```
Токен створюється через `bin2hex(random_bytes(32))` і вставляється в кожну форму (`csrfField()`); API приймає його із заголовка `X-CSRF-Token`.

Приховування помилок (`bootstrap.php`):
```php
ini_set('display_errors', '0');
ini_set('log_errors', '1');
set_exception_handler(function (Throwable $e): void {
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    http_response_code(500);
    // ...загальне повідомлення без деталей...
});
```

Безпечний `id` (`lib/validation.php`):
```php
function parseId(mixed $raw): ?int {
    if (!is_string($raw) || !ctype_digit($raw) || strlen($raw) > 9 || (int) $raw < 1) {
        return null;
    }
    return (int) $raw;
}
```

Захист від зловживання `confirm()`: діалог у `app.js` лише зручність для користувача. Він не захищає від підробленого запиту, бо зловмисний сайт просто не запускає наш JavaScript. Справжній захист дає CSRF-токен.

## Як перевірити

### SQL-ін'єкція
```bash
curl -s -G "http://127.0.0.1:8000/api.php" --data-urlencode "resource=books" --data-urlencode "author=' OR '1'='1"
```
Очікується `{"success":true,"data":[]}`. Те саме у полі «Автор» на сторінці.

### XSS
На сторінці додати книгу з назвою `<script>alert(1)</script>` і автором `<img src=x onerror=alert(1)>`.
Рядки відображаються як текст, вікно `alert` не з'являється. У DevTools → Network → заголовки відповіді є `Content-Security-Policy`.

### CSRF: сторінки й атака
Перевірка «до»: запустити стару версію й атакуючу сторінку.
```bash
cd php4 && php -S 127.0.0.1:8000        # термінал 1
cd php8/attack && php -S 127.0.0.1:8001 # термінал 2
```
Відкрити http://127.0.0.1:8001 і натиснути кнопку A. Книга id=1 видалена без жодного токена.
Так само з `cd php6 && php -S 127.0.0.1:8000` і кнопкою B: книга id=2 видана.
Після кожної перевірки відновити дані: `schema.sql`.

Перевірка «після»: зупинити старий сервер і запустити `php8` на 8000. Кнопка A повертає «Недійсний CSRF-токен», кнопка B повертає JSON із кодом 403.

### CSRF: curl
```bash
# 403: без токена
curl -i -X POST "http://127.0.0.1:8000/delete.php" -d "id=1"
curl -i -X POST "http://127.0.0.1:8000/api.php?resource=books&action=checkout&id=1"

# 405: видалення через GET
curl -i "http://127.0.0.1:8000/delete.php?id=1"

# Отримати токен і cookie сесії
TOKEN=$(curl -s -c cookies.txt "http://127.0.0.1:8000/api.php?resource=csrf" | sed -E 's/.*"csrf_token":"([a-f0-9]+)".*/\1/')

# 403: неправильний токен
curl -i -b cookies.txt -H "X-CSRF-Token: wrong" -X POST "http://127.0.0.1:8000/api.php?resource=books&action=checkout&id=1"

# 200 (або 409, якщо вже видана): правильний токен
curl -i -b cookies.txt -H "X-CSRF-Token: $TOKEN" -X POST "http://127.0.0.1:8000/api.php?resource=books&action=checkout&id=1"
```

### Валідація й типи
```bash
# 400: надто довга назва
curl -i -b cookies.txt -H "X-CSRF-Token: $TOKEN" -X POST "http://127.0.0.1:8000/api.php?resource=books" \
  -d "title=$(printf 'A%.0s' {1..300})" -d "author=Тест" -d "year=2020" -d "isbn=9781234567811"

# 400: не вистачає полів
curl -i -b cookies.txt -H "X-CSRF-Token: $TOKEN" -X POST "http://127.0.0.1:8000/api.php?resource=books" -d "title=Лише назва"
```
Для `id[]=5`: на сторінці форми видалення id приходить з токеном, тому перевіряємо через `parseId`: `curl -b cookies.txt -X POST "http://127.0.0.1:8000/delete.php" -d "id[]=5" -d "csrf_token=$TOKEN"` повертає редирект із повідомленням «Некоректний id», книги не видаляються.

### Обробка помилок
У `config.php` тимчасово вказати неправильний пароль і відкрити сторінку: користувач бачить «Щось пішло не так», а в терміналі з `php -S` лише запис про помилку. Повернути правильний пароль.

## Підготовка до захисту (3–5 хв)
1. **Що зроблено:** бібліотека книг про F1: від масивів і форм (1–2) через класи й PDO (3–4) до AJAX, API, оптимізації (5–7) та аудиту безпеки (8).
2. **Рішення:** прості файли без фреймворка; один `BookRepository`, який використовують і сторінки, і API; кеш скидається всередині репозиторію, тому його неможливо забути.
3. **Знайдено й усунено:** відсутність CSRF-токена (показано атаку на 8001), показ внутрішніх помилок, відсутність ліміту довжини, помилка з `(int)` для масиву в `id`.
4. **Підтверджено відсутність:** SQL-ін'єкцій (підготовлені запити) і XSS (екранування).
5. **Що б зробили далі:** автентифікація користувачів і ролей, rate limiting, HTTPS (`secure` cookie).