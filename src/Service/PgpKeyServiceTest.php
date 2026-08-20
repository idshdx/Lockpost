<?php

namespace App\Service;

use App\DTO\PgpKeyResult;
use App\Exception\AppException;

/**
 * Test-only PGP key service that returns a precomputed key for test@example.com.
 *
 * Extends the real PgpKeyService so Symfony DI's type check passes when this
 * is injected into MessageController (which type-hints PgpKeyService).
 *
 * Both getPublicKeyByEmail() and getPgpKeyResult() are overridden — controllers
 * call getPgpKeyResult(), so overriding only getPublicKeyByEmail() leaves the
 * real keyserver lookup in play for the most common code path.
 */
class PgpKeyServiceTest extends PgpKeyService
{
    private readonly string $testKeyPath;
    private ?string $cachedKey = null;

    public function __construct(string $testKeyPath)
    {
        // Don't call parent — parent constructor sets up gnupg with real keys.
        $this->testKeyPath = $testKeyPath;
    }

    private function loadKey(): string
    {
        if ($this->cachedKey === null) {
            if (!file_exists($this->testKeyPath)) {
                throw new AppException('Test PGP key file not found: ' . $this->testKeyPath);
            }
            $this->cachedKey = file_get_contents($this->testKeyPath);
            if ($this->cachedKey === false) {
                throw new AppException('Failed to read test PGP key file');
            }
        }
        return $this->cachedKey;
    }

    /** {@inheritdoc} */
    public function getPublicKeyByEmail(string $email): string
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AppException('Invalid email address format');
        }

        return $this->loadKey();
    }

    /** {@inheritdoc} */
    public function getPgpKeyResult(string $email): PgpKeyResult
    {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AppException('Invalid email address format');
        }

        $key = $this->loadKey();

        $emails = [];
        if (preg_match_all('/<([^>]+@[^>]+)>/', $key, $matches)) {
            $emails = array_unique($matches[1]);
        }

        return new PgpKeyResult(
            publicKey: $key,
            source: 'test-fixture',
            fingerprint: $this->extractFingerprint($key),
            emails: $emails,
        );
    }

    /**
     * Extract a fingerprint placeholder from the key block.
     *
     * We avoid shelling out to gpg (not available in test service context).
     * The fingerprint here is a SHA-256 hex digest of the key block — not a
     * real PGP fingerprint, but a stable identifier sufficient for UI rendering tests.
     */
    private function extractFingerprint(string $keyBlock): string
    {
        return strtoupper(substr(hash('sha256', $keyBlock), 0, 40));
    }
}
