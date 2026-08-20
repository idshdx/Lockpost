<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E2E tests for the /server-key endpoint.
 *
 * Validates that the server's public key can be downloaded with
 * proper content-type and content-disposition headers.
 */
class ServerKeyDownloadTest extends WebTestCase
{
    /**
     * Tests that the server key download returns 200 with plain text content.
     */
    public function testServerKeyDownloadReturns200(): void
    {
        $client = static::createClient();
        $client->request('GET', '/server-key');

        self::assertResponseStatusCodeSame(200);

        $response = $client->getResponse();

        // Should be text/plain
        self::assertStringContainsString('text/plain', $response->headers->get('Content-Type'));

        // Should have content-disposition header for download
        $contentDisposition = $response->headers->get('Content-Disposition');
        self::assertStringContainsString('attachment', $contentDisposition);
        self::assertStringContainsString('server-public-key.asc', $contentDisposition);
    }

    /**
     * Tests that the downloaded key is a valid PGP public key block.
     */
    public function testDownloadedKeyIsValidPgpPublicKey(): void
    {
        $client = static::createClient();
        $client->request('GET', '/server-key');

        $content = $client->getResponse()->getContent();

        // Should contain PGP public key markers
        self::assertStringContainsString('-----BEGIN PGP PUBLIC KEY BLOCK-----', $content);
        self::assertStringContainsString('-----END PGP PUBLIC KEY BLOCK-----', $content);
    }

    /**
     * Tests that the downloaded key is not empty.
     */
    public function testDownloadedKeyIsNotEmpty(): void
    {
        $client = static::createClient();
        $client->request('GET', '/server-key');

        $content = $client->getResponse()->getContent();

        self::assertNotEmpty($content);
        self::assertGreaterThan(100, strlen($content));
    }
}
