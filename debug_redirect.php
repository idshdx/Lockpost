#!/usr/bin/env php
<?php
require __DIR__ . '/vendor/autoload.php';

use Symfony\Component\Dotenv\Dotenv;
use App\Kernel;

$_SERVER['APP_ENV'] = 'test';
if (!isset($_SERVER['APP_SECRET'])) {
    $line = trim(file_get_contents(__DIR__ . '/.env.test'));
    if (preg_match('/^APP_SECRET=(.+)$/m', $line, $m)) {
        $_SERVER['APP_SECRET'] = trim($m[1], " \t\r\n'");
    }
}

(new Dotenv())->bootEnv(__DIR__ . '/.env');

$kernel = new Kernel($_SERVER['APP_ENV'], false);
$kernel->boot();

$request = Symfony\Component\HttpFoundation\Request::create('/submit/invalid-token-xyz');
$response = $kernel->handle($request);

$status = $response->getStatusCode();
$isRedirect = $response->isRedirect();
$location = $response->headers->get('Location');
$contentLen = strlen($response->getContent());

printf("GET /submit/invalid-token-xyz → status=%d redirect=%s", $status, $isRedirect ? 'YES' : 'NO');
if ($location) printf(" location=%s", $location);
printf(" content_len=%d\n", $contentLen);
