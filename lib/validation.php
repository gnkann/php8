<?php

/**
 * Перевіряє дані форми книги.
 * Повертає [очищені дані, масив помилок].
 */
function validateBookInput(array $input): array {
    $get = fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';

    $data = [
        'title'        => $get('title'),
        'author'       => $get('author'),
        'year'         => $get('year'),
        'isbn'         => $get('isbn'),
        'is_available' => isset($input['is_available']),
    ];

    $errors = [];
    $currentYear = (int) date('Y');

    if ($data['title'] === '') {
        $errors['title'] = 'Назва обов\'язкова';
    } elseif (mb_strlen($data['title']) > 255) {
        $errors['title'] = 'Назва має бути не довшою за 255 символів';
    }

    if ($data['author'] === '') {
        $errors['author'] = 'Автор обов\'язковий';
    } elseif (mb_strlen($data['author']) > 255) {
        $errors['author'] = 'Ім\'я автора має бути не довшим за 255 символів';
    }

    if (!ctype_digit($data['year']) || strlen($data['year']) > 4
        || (int) $data['year'] < 1450 || (int) $data['year'] > $currentYear) {
        $errors['year'] = "Рік має бути числом від 1450 до $currentYear";
    }

    if (!preg_match('/^\d{10}(\d{3})?$/D', $data['isbn'])) {
        $errors['isbn'] = 'ISBN має містити 10 або 13 цифр';
    }

    return [$data, $errors];
}

// Повертає додатне ціле число або null.
// Масив id[]=5 чи рядок "5abc" відхиляються, а не перетворюються через (int).
function parseId(mixed $raw): ?int {
    if (!is_string($raw) || !ctype_digit($raw) || strlen($raw) > 9 || (int) $raw < 1) {
        return null;
    }
    return (int) $raw;
}