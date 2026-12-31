<?php

function redlabPublicFormAllowed(PDO $pdo, string $scope, string $identity, int $max): bool
{
    $bucket = hash('sha256', $scope . "\0" . $identity);
    $window = intdiv(time(), 900) * 900;
    // The database caps increments atomically. A follow-up read can only make the decision stricter.
    $pdo->prepare('INSERT INTO public_form_limits (bucket, window_start) VALUES (?, ?)
        ON DUPLICATE KEY UPDATE requests = LEAST(65535, requests + 1)')->execute([$bucket, $window]);
    $stmt = $pdo->prepare('SELECT requests FROM public_form_limits WHERE bucket = ? AND window_start = ?');
    $stmt->execute([$bucket, $window]);
    if (random_int(1, 100) === 1) {
        $pdo->prepare('DELETE FROM public_form_limits WHERE window_start < ?')->execute([$window - 86400]);
    }
    return (int) $stmt->fetchColumn() <= $max;
}

function redlabFormInput(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}
