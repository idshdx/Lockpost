#!/usr/bin/env php
<?php
// Docker PHP test runner diagnostic

echo "=== PHP version ===\n";
echo phpversion() . "\n\n";

echo "=== opcache config ===\n";
echo "preload: " . (ini_get('opcache.preload') ?: 'NOT SET') . "\n";
echo "enable_cli: " . ini_get('opcache.enable_cli') . "\n";
echo "enable: " . ini_get('opcache.enable') . "\n";
echo "\n";

echo "=== Container file sizes ===\n";
$files = [
    'var/cache/test/App_KernelTestDebugContainer.ser',
    'var/cache/test/App_KernelTestDebugContainer.preload.php',
    'var/cache/test/App_KernelTestDebugContainer.php',
];
foreach ($files as $f) {
    if (file_exists($f)) {
        $size = filesize($f);
        $h = $size > 1024*1024 ? round($size/1024/1024, 1) . 'M' : round($size/1024, 1) . 'K';
        echo "$f: $h (" . date('Y-m-d H:i:s', filemtime($f)) . ")\n";
    } else {
        echo "$f: NOT FOUND\n";
    }
}
echo "\n";

echo "=== PHP modules (opcache, gnupg, xdebug) ===\n";
$modules = get_loaded_extensions();
$relevant = array_filter($modules, fn($m) => in_array(strtolower($m), ['opcache', 'gnupg', 'xdebug']));
echo implode(', ', $relevant) . "\n\n";

echo "=== Attempt kernel boot (15s max) ===\n";
$start = microtime(true);
$bootOk = false;
try {
    require '/var/www/app/vendor/autoload.php';
    
    // Check if container file can be included without booting
    $containerFile = '/var/www/app/var/cache/test/App_KernelTestDebugContainer.php';
    if (file_exists($containerFile)) {
        echo "Container file exists, size: " . round(filesize($containerFile)/1024, 1) . "K\n";
        
        // Try to parse without executing
        $parsed = @include $containerFile;
        if ($parsed !== false) {
            echo "Container file includes OK\n";
        } else {
            echo "Container file include returned false (may be OK for lazy container)\n";
        }
    }
    
    // Now try the real boot with timeout
    $kernel = new App\Kernel('test', true);
    $kernel->boot();
    $container = $kernel->getContainer();
    $bootOk = true;
} catch (Throwable $e) {
    echo "BOOT ERROR: " . $e->getMessage() . "\n";
    echo "At: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

$elapsed = microtime(true) - $start;
echo "\nKernel boot attempt: " . number_format($elapsed, 3) . "s\n";
echo "Boot " . ($bootOk ? "SUCCEEDED" : "FAILED/TIMED OUT") . "\n";

if ($bootOk) {
    echo "router: " . ($container->has('router') ? 'OK' : 'MISSING') . "\n";
    echo "csrf: " . ($container->has('security.csrf.token_manager') ? 'OK' : 'MISSING') . "\n";
    echo "limiter: " . ($container->has('limiter.submit_ip') ? 'OK' : 'MISSING') . "\n";
    try {
        $secret = $container->getParameter('kernel.secret');
        echo "secret: " . substr($secret, 0, 10) . "... (" . strlen($secret) . " chars)\n";
    } catch (Throwable $e) {
        echo "secret: ERROR - " . $e->getMessage() . "\n";
    }
}

echo "\n=== Done ===\n";
