<?php
/**
 * Lightweight .env loader.
 *
 * Reads an optional `.env` file next to the project root and exports its
 * KEY=VALUE pairs as real environment variables. Values already present in
 * the process environment are never overwritten (real env always wins).
 * Lines starting with '#' are ignored; quoted values are unquoted.
 *
 * Returns the number of variables loaded (0 when no .env file exists).
 */
function env_load($root) {
    $file = rtrim($root, '/\\') . '/.env';
    if (!is_file($file)) return 0;
    $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if ($lines === false) return 0;
    $loaded = 0;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#') continue;
        $eq = strpos($line, '=');
        if ($eq === false) continue;
        $key = trim(substr($line, 0, $eq));
        $value = trim(substr($line, $eq + 1));
        if ($key === '' || getenv($key) !== false) continue;
        $first = $value[0] ?? '';
        $last = substr($value, -1);
        if (($first === '"' || $first === "'") && $last === $first) {
            $value = substr($value, 1, -1);
        }
        putenv($key . '=' . $value);
        $_ENV[$key] = $value;
        $loaded++;
    }
    return $loaded;
}