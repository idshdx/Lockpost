#!/usr/bin/env php
<?php
// Minimal Symfony kernel booter: load test env, boot kernel, fire request.
// Bypasses WebTestCase overhead to see raw HTTP status.

require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use App\Kernel;

// Force test environment + load secrets from .env.test before Dotenv boots .env.
$_SERVER['APP_ENV'] = 'test';
if (!isset($_SERVER['APP_SECRET'])) {
    $line = trim(file_get_contents(__DIR__ . '/.env.test'));
    if (preg_match('/^APP_SECRET=(.+)$/m', $line, $m)) {
        $_SERVER['APP_SECRET'] = trim($m[1], " \t\r\n'");
    }
}

(new Dotenv())->bootEnv(__DIR__ . '/.env');

$kernel = new Kernel($_SERVER['APP_ENV'], (bool) $_SERVER['APP_DEBUG'] ?? false);
$kernel->boot();

$request = Symfony\Component\HttpFoundation\Request::create('/submit/badjson');
$request->headers->set('Content-Type', 'application/json');
$request->setMethod('POST');
$request->setContent('not json');

$response = $kernel->handle($request);
echo "POST /submit/badjson —> " . $response->getStatusCode() . " " . $response->getReasonPhrase() . PHP_EOL;
