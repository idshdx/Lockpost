#!/usr/bin/env php
<?php
require '/var/www/app/vendor/autoload.php';
putenv('APP_ENV=test');
$_SERVER['APP_ENV'] = 'test';
$_ENV['APP_ENV'] = 'test';

// Load .env.test manually
$lines = file('/var/www/app/.env.test', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    $line = trim($line);
    if ($line === '' || $line[0] === '#') continue;
    $pos = strpos($line, '=');
    if ($pos === false) continue;
    $key = trim(substr($line, 0, $pos));
    $val = trim(substr($line, $pos + 1));
    $hashPos = strpos($val, '#');
    if ($hashPos !== false) {
        $before = substr($val, 0, $hashPos);
        if ((substr_count($before, '"') + substr_count($before, "'")) % 2 === 0) {
            $val = rtrim(substr($val, 0, $hashPos));
        }
    }
    $len = strlen($val);
    if ($len >= 2 && $val[0] === '"' && $val[$len-1] === '"') {
        $val = substr($val, 1, -1);
    }
    $len = strlen($val);
    if ($len >= 2 && $val[0] === "'" && $val[$len-1] === "'") {
        $val = substr($val, 1, -1);
    }
    if (in_array($key, ['APP_SECRET', 'APP_TOKEN_TTL', 'APP_MAIL_FROM'])) {
        $_SERVER[$key] = $val;
        $_ENV[$key] = $val;
        putenv($key . '=' . $val);
    }
}

echo "APP_SECRET: " . ($_SERVER['APP_SECRET'] ?? 'NOT SET') . "\n";
echo "APP_TOKEN_TTL: " . ($_SERVER['APP_TOKEN_TTL'] ?? 'NOT SET') . "\n";

$secret = $_SERVER['APP_SECRET'] ?? $_ENV['APP_SECRET'] ?? 'missing';
$ttl = (int)($_SERVER['APP_TOKEN_TTL'] ?? 604800);

$service = new App\Service\TokenLinkService($secret, $ttl);
$token = $service->generateLink('test@example.com');
echo "Token: $token\n";

$email = $service->validateLink($token);
echo "Validated email: $email\n";
