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

// Build raw HTTP request string and let the kernel parse it
$rawRequest = "POST /message/submit HTTP/1.1\r\n";
$rawRequest .= "Host: localhost\r\n";
$rawRequest .= "Content-Type: application/json\r\n";
$rawRequest .= "Content-Length: 9\r\n";
$rawRequest .= "\r\n";
$rawRequest .= "not json";

$request = Symfony\Component\HttpFoundation\Request::createFromGlobals();
// Can't easily simulate raw input — use the controller's parseRequestBody directly instead
// Let's just test via the kernel with a properly constructed request

$request = Symfony\Component\HttpFoundation\Request::create('/message/submit', 'POST');
$request->headers->set('Content-Type', 'application/json');
// Use 내용을 setter 대신 인자로 직접 전달
// Symfony Request stores raw content in php://input; we need to set it differently
// Let's use the kernel browser approach or just invoke the controller method directly

// Simplest: create request with content via the constructor's $content parameter
$request = new Symfony\Component\HttpFoundation\Request(
    [], // query
    [], // request
    [], // attributes
    [], // cookies
    [], // files
    [], // server
    'not json' // content
);
$request->headers->set('Content-Type', 'application/json');
$request->setMethod('POST');

$response = $kernel->handle($request);

$content = $response->getContent();
$len = strlen($content);
$ct = $response->headers->get('Content-Type');

printf("POST /message/submit (bad JSON) → status=%d content_type=%s content_len=%d\n", $response->getStatusCode(), $ct, $len);
echo "Body: " . $content . "\n";
