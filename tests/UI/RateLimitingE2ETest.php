<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E2E tests for rate limiting enforcement across the application.
 *
 * Tests that rate limiters are properly configured in the container.
 * Actual rate limit enforcement requires sending many requests which
 * may interfere with other tests, so we verify the infrastructure.
 */
class RateLimitingE2ETest extends WebTestCase
{
    /**
     * Tests that the link_generation rate limiter is configured in the container.
     */
    public function testLinkGenerationRateLimiterIsConfigured(): void
    {
        $container = static::getContainer();

        self::assertTrue($container->has('limiter.link_generation'));
        self::assertTrue($container->has('limiter.link_generation_failed'));
    }

    /**
     * Tests that the submit_ip rate limiter is configured.
     */
    public function testSubmitIpRateLimiterIsConfigured(): void
    {
        $container = static::getContainer();

        self::assertTrue($container->has('limiter.submit_ip'));
    }

    /**
     * Tests that the submit_token rate limiter is configured.
     */
    public function testSubmitTokenRateLimiterIsConfigured(): void
    {
        $container = static::getContainer();

        self::assertTrue($container->has('limiter.submit_token'));
    }
}
