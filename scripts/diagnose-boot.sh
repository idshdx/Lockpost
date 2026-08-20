#!/usr/bin/env bash
set -e

echo "=== PHP version ==="
php -v | head -1
echo ""

echo "=== opcache config ==="
php_ini() { php -r "echo ini_get('$1') . PHP_EOL;" 2>/dev/null; }
echo "preload: $(php_ini opcache.preload)"
echo "enable_cli: $(php_ini opcache.enable_cli)"
echo ""

echo "=== Container file sizes ==="
for f in \
  var/cache/test/App_KernelTestDebugContainer.ser \
  var/cache/test/App_KernelTestDebugContainer.preload.php \
  var/cache/test/App_KernelTestDebugContainer.php; do
  if [ -f "$f" ]; then
    ls -lh "$f"
  else
    echo "$f: not found"
  fi
done
echo ""

echo "=== PHP modules (opcache, gnupg, xdebug) ==="
php -m 2>/dev/null | grep -i -E "(opcache|gnupg|xdebug)" | head -5
echo ""

echo "=== Run BootstrapTest (20s timeout) ==="
cd /var/www/app
timeout 20 ./vendor/bin/phpunit tests/BootstrapTest.php \
  --filter testKernelBootsSuccessfully \
  --verbose --display-deprecations --display-errors --display-notices \
  2>&1 | head -40
echo "PHPUNIT_EXIT=$?"
