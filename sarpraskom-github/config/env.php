<?php
/**
 * Loader konfigurasi lokal dari `config/secrets.php` dan environment variables.
 */

function app_secrets(): array
{
    static $secrets = null;
    if ($secrets !== null) {
        return $secrets;
    }

    $secretsFile = __DIR__ . '/secrets.php';
    if (is_file($secretsFile)) {
        $loaded = require $secretsFile;
        $secrets = is_array($loaded) ? $loaded : [];
    } else {
        $secrets = [];
    }

    return $secrets;
}

function app_config(string $key, string $envName, string $default = ''): string
{
    $envVal = getenv($envName);
    if ($envVal !== false && $envVal !== '') {
        return (string)$envVal;
    }
    $secrets = app_secrets();
    if (isset($secrets[$key]) && is_string($secrets[$key]) && $secrets[$key] !== '') {
        return $secrets[$key];
    }
    return $default;
}
