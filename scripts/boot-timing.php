<?php
// Quick kernel boot timing diagnostic
$start = microtime(true);

require '/var/www/app/vendor/autoload.php';

$kernel = new App\Kernel('test', true);
$kernel->boot();
$container = $kernel->getContainer();

$elapsed = microtime(true) - $start;
echo "Kernel boot: " . number_format($elapsed, 3) . "s\n";

// Check critical services
$hasRouter = $container->has('router');
$hasCsrf = $container->has('security.csrf.token_manager');
$hasLimiter = $container->has('limiter.submit_ip');

echo "router: " . ($hasRouter ? "OK" : "MISSING") . "\n";
echo "csrf: " . ($hasCsrf ? "OK" : "MISSING") . "\n";
echo "limiter: " . ($hasLimiter ? "OK" : "MISSING") . "\n";

// Try getting the secret
try {
    $secret = $container->getParameter('kernel.secret');
    echo "secret: " . substr($secret, 0, 8) . "...\n";
} catch (\Exception $e) {
    echo "secret: ERROR - " . $e->getMessage() . "\n";
}
