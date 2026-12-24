<?php
declare(strict_types=1);

// Minimal .env loader. Keep .env outside the public web root in production.
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key); $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) { putenv($key . '=' . $value); $_ENV[$key] = $value; }
    }
}
function env_value(string $key, ?string $default = null): ?string {
    $value = getenv($key);
    return $value === false ? $default : $value;
}
date_default_timezone_set(env_value('APP_TIMEZONE', 'Africa/Casablanca') ?? 'Africa/Casablanca');
