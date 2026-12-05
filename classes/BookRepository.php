<?php

require_once __DIR__ . '/../lib/cache.php';

class BookRepository {
    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function getAll(): array {
        return $this->pdo->query('SELECT * FROM books ORDER BY id')->fetchAll();
    }

    public function findById(int $id): ?array {
        $stmt = $this->pdo->prepare('SELECT * FROM books WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findByAuthor(string $author): array {
        $stmt = $this->pdo->prepare('SELECT * FROM books WHERE author = :author ORDER BY id');
        $stmt->execute([':author' => $author]);
        return $stmt->fetchAll();
    }

    // Кешується на 30 с, кеш скидається при будь-якій зміні даних
    public function listAvailable(): array {
        $cached = cacheGet(AVAILABLE_CACHE_KEY, AVAILABLE_CACHE_TTL);
        if ($cached !== null) {
            return $cached;
        }
        $rows = $this->pdo->query('SELECT * FROM books WHERE is_available = 1 ORDER BY id')->fetchAll();
        cacheSet(AVAILABLE_CACHE_KEY, $rows);
        return $rows;
    }

    public function addBook(string $title, string $author, int $year, string $isbn, bool $isAvailable): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO books (title, author, year, isbn, is_available)
             VALUES (:title, :author, :year, :isbn, :is_available)'
        );
        $stmt->execute([
            ':title' => $title,
            ':author' => $author,
            ':year' => $year,
            ':isbn' => $isbn,
            ':is_available' => $isAvailable ? 1 : 0,
        ]);
        cacheForget(AVAILABLE_CACHE_KEY);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateBook(int $id, string $title, string $author, int $year, string $isbn, bool $isAvailable): int {
        $stmt = $this->pdo->prepare(
            'UPDATE books
             SET title = :title, author = :author, year = :year, isbn = :isbn, is_available = :is_available
             WHERE id = :id'
        );
        $stmt->execute([
            ':title' => $title,
            ':author' => $author,
            ':year' => $year,
            ':isbn' => $isbn,
            ':is_available' => $isAvailable ? 1 : 0,
            ':id' => $id,
        ]);
        cacheForget(AVAILABLE_CACHE_KEY);
        return $stmt->rowCount();
    }

    public function deleteBook(int $id): int {
        $stmt = $this->pdo->prepare('DELETE FROM books WHERE id = :id');
        $stmt->execute([':id' => $id]);
        cacheForget(AVAILABLE_CACHE_KEY);
        return $stmt->rowCount();
    }

    // Видати книгу. false, якщо вона вже видана або не існує
    public function checkoutBook(int $id): bool {
        $stmt = $this->pdo->prepare('UPDATE books SET is_available = 0 WHERE id = :id AND is_available = 1');
        $stmt->execute([':id' => $id]);
        cacheForget(AVAILABLE_CACHE_KEY);
        return $stmt->rowCount() > 0;
    }

    // Повернути книгу. false, якщо вона вже доступна або не існує
    public function returnBook(int $id): bool {
        $stmt = $this->pdo->prepare('UPDATE books SET is_available = 1 WHERE id = :id AND is_available = 0');
        $stmt->execute([':id' => $id]);
        cacheForget(AVAILABLE_CACHE_KEY);
        return $stmt->rowCount() > 0;
    }
}