<?php /** @noinspection PhpIncludeInspection */

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

// Fallback: if APP_ENV is not set anywhere, default to 'test' for CLI testing.
if (!isset($_SERVER['APP_ENV']) && !isset($_ENV['APP_ENV'])) {
    $_SERVER['APP_ENV'] = 'test';
}

/**
 * Parse a dotenv-style file and extract env vars into $_SERVER / $_ENV.
 *
 * Handles:
 *   - KEY=value
 *   - KEY="value with spaces"
 *   - KEY='value with spaces'
 *   - Inline comments after # (stripped from value)
 *   - Skips blank lines and full-line comments
 */
function loadEnvFile(string $filePath, array $allowedKeys): void
{
    if (!file_exists($filePath)) {
        return;
    }

    foreach (file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $rawLine) {
        $line = trim($rawLine);

        // Skip blank lines and full-line comments.
        if ($line === '' || $line[0] === '#') {
            continue;
        }

        // Find the first = that is not inside quotes.
        $equalPos = strpos($line, '=');
        if ($equalPos === false) {
            continue;
        }

        $key = trim(substr($line, 0, $equalPos));
        $rawValue = trim(substr($line, $equalPos + 1));

        // Strip inline comment (everything after an unquoted #).
        $hashPos = strpos($rawValue, '#');
        if ($hashPos !== false) {
            // Check if the # is inside quotes.
            $beforeHash = substr($rawValue, 0, $hashPos);
            $quoteCount = substr_count($beforeHash, '"') + substr_count($beforeHash, "'");
            if ($quoteCount % 2 === 0) {
                $rawValue = rtrim(substr($rawValue, 0, $hashPos));
            }
        }

        // Unquote if wrapped in matching quotes.
        $len = strlen($rawValue);
        if ($len >= 2) {
            $first = $rawValue[0];
            $last = $rawValue[$len - 1];
            if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                $rawValue = substr($rawValue, 1, -1);
            }
        }

        if (in_array($key, $allowedKeys, true)) {
            $_SERVER[$key] = $rawValue;
            $_ENV[$key] = $rawValue;
        }
    }
}

// Load critical test env vars from .env.test before Dotenv::bootEnv('.env').
// This ensures APP_SECRET and other variables are available during container
// compilation — without this, Dotenv only reads .env (which has dev values
// or is incomplete), and the test container fails to build.
if (!isset($_SERVER['APP_SECRET']) && !isset($_ENV['APP_SECRET'])) {
    $testEnvFile = dirname(__DIR__) . '/.env.test';
    $allowed = [
        'APP_SECRET', 'PGP_PRIVATE_KEY_PASSPHRASE', 'APP_MAIL_FROM',
        'APP_TOKEN_TTL', 'APP_TOKEN_STATEFUL', 'MAILER_DSN',
        'MESSENGER_TRANSPORT_DSN', 'LOCK_DSN', 'TRUSTED_PROXIES',
        'SESSION_AUTO_START', 'SYMFONY_DEPRECATIONS_HELPER',
        'KERNEL_CLASS', 'PANTHER_APP_ENV', 'PANTHER_ERROR_SCREENSHOT_DIR',
    ];
    loadEnvFile($testEnvFile, $allowed);
}

if (file_exists(dirname(__DIR__) . '/config/bootstrap.php')) {
    require dirname(__DIR__) . '/config/bootstrap.php';
} elseif (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');
}

// Ensure CLI-specific environment variables are set for testing
if (PHP_SAPI === 'cli') {
    $_SERVER['APP_ENV'] = $_SERVER['APP_ENV'] ?? 'test';
    $_SERVER['SESSION_AUTO_START'] = false;
}
