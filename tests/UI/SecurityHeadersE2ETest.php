<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V2 E2E tests for security headers.
 *
 * Verifies that the application sends critical security headers on every response.
 *
 * The SecurityHeadersListener adds: X-Robots-Tag, X-Content-Type-Options,
 * X-Frame-Options, and Referrer-Policy to every response.
 */
class SecurityHeadersE2ETest extends WebTestCase
{
    /** Tests that X-Robots-Tag header is present (prevents search engine indexing). */
    public function testXRobotsTagHeader(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        self::assertTrue($response->headers->has('x-robots-tag'),
            'X-Robots-Tag header missing');
        self::assertStringContainsString('noindex', $response->headers->get('x-robots-tag'));
    }

    /** Tests that security headers are present on all pages. */
    public function testXRobotsTagOnAllPages(): void
    {
        $client = static::createClient();

        foreach (['/', '/about', '/privacy', '/verify'] as $path) {
            $client->request('GET', $path);
            $response = $client->getResponse();

            self::assertTrue(
                $response->headers->has('x-robots-tag'),
                "X-Robots-Tag missing on $path"
            );
        }
    }

    /** Tests that the response content type is text/html. */
    public function testContentTypeIsHtml(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        self::assertStringContainsString('text/html', $response->headers->get('content-type', ''));
    }

    /** Tests that cache-control headers prevent caching of sensitive pages. */
    public function testCacheControlPreventsCaching(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        $cacheControl = $response->headers->get('cache-control', '');
        self::assertStringContainsString('private', $cacheControl);
    }

    /** Tests that no server version headers leak implementation details. */
    public function testNoServerHeader(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        // Server header should not be present
        self::assertFalse($response->headers->has('server'),
            'Server header should not be present');
    }

    /** Tests that X-Content-Type-Options header is present (prevents MIME sniffing). */
    public function testXContentTypeOptionsHeader(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        self::assertTrue($response->headers->has('x-content-type-options'),
            'X-Content-Type-Options header missing');
        self::assertSame('nosniff', $response->headers->get('x-content-type-options'));
    }

    /** Tests that X-Frame-Options header is present (prevents clickjacking). */
    public function testXFrameOptionsHeader(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $response = $client->getResponse();
        self::assertTrue($response->headers->has('x-frame-options'),
            'X-Frame-Options header missing');
        self::assertSame('DENY', $response->headers->get('x-frame-options'));
    }
}
