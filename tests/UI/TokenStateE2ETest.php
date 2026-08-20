<?php

namespace App\Tests\UI;

use App\Service\TokenStateService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E2E tests for token state management.
 *
 * In test mode, APP_TOKEN_STATEFUL=0 (stateless), so the TokenStateService
 * trusts token crypto and validateToken() always returns true.
 * These tests validate that behavior.
 */
class TokenStateE2ETest extends WebTestCase
{
    /**
     * Tests that the TokenStateService is available in the container.
     */
    public function testTokenStateServiceIsAvailable(): void
    {
        $container = static::getContainer();
        self::assertTrue($container->has(TokenStateService::class));
    }

    /**
     * Tests that in stateless mode (APP_TOKEN_STATEFUL=0), validateToken
     * always returns true (trusts token crypto).
     */
    public function testStatelessModeTrustsTokenCrypto(): void
    {
        $container = static::getContainer();
        $tokenStateService = $container->get(TokenStateService::class);

        self::assertFalse($tokenStateService->isEnabled());

        // Any token should be valid in stateless mode
        self::assertTrue($tokenStateService->validateToken('any-token'));
        self::assertTrue($tokenStateService->validateToken('another-token'));
    }

    /**
     * Tests that in stateless mode, consumeToken is a no-op.
     */
    public function testStatelessModeConsumeTokenIsNoOp(): void
    {
        $container = static::getContainer();
        $tokenStateService = $container->get(TokenStateService::class);

        // Should not throw
        $tokenStateService->consumeToken('some-token');

        // Token should still be valid
        self::assertTrue($tokenStateService->validateToken('some-token'));
    }

    /**
     * Tests that in stateless mode, revokeToken is a no-op.
     */
    public function testStatelessModeRevokeTokenIsNoOp(): void
    {
        $container = static::getContainer();
        $tokenStateService = $container->get(TokenStateService::class);

        // Should not throw
        $tokenStateService->revokeToken('some-token');

        // Token should still be valid (stateless mode doesn't track revocation)
        self::assertTrue($tokenStateService->validateToken('some-token'));
    }

    /**
     * Tests that the service reports its enabled state correctly.
     */
    public function testTokenStateServiceReportsEnabledState(): void
    {
        $container = static::getContainer();
        $tokenStateService = $container->get(TokenStateService::class);

        // In test mode, stateful is disabled
        self::assertFalse($tokenStateService->isEnabled());
    }
}
