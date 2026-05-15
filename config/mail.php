<?php
// .env faylini o'qish
function loadEnv($path) {
    if (!file_exists($path)) return false;

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') === false) continue;
        list($name, $value) = explode('=', $line, 2);
        $name  = trim($name);
        $value = trim($value);
        if (!empty($name)) {
            putenv("$name=$value");
            $_ENV[$name] = $value;
        }
    }
    return true;
}

// Public papkadan tashqaridagi .env ni o'qish
$envPath = __DIR__ . '/../../diary_config/.env';

if (!loadEnv($envPath)) {
    die('Konfiguratsiya fayli topilmadi!');
}

define('MAIL_HOST',     getenv('MAIL_HOST')     ?: '');
define('MAIL_PORT',     getenv('MAIL_PORT')     ?: 587);
define('MAIL_USERNAME', getenv('MAIL_USERNAME') ?: '');
define('MAIL_PASSWORD', getenv('MAIL_PASSWORD') ?: '');
define('MAIL_FROM',     getenv('MAIL_FROM')     ?: '');
define('MAIL_FROM_NAME',getenv('MAIL_FROM_NAME')?: '');