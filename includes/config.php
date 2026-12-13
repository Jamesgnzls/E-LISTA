<?php
function app_config(string $key, string $default = ''): string
{
    static $config;
    if ($config === null) {
        $path = getenv('ELISTA_CONFIG') ?: dirname(__DIR__, 3) . '/elista-config.php';
        $config = is_file($path) ? require $path : [];
    }
    $value = getenv($key);
    return $value !== false ? $value : (string) ($config[$key] ?? $default);
}

