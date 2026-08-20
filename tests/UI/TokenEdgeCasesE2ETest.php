<?php

namespace App\Tests\UI;

use App\Service\TokenLinkService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V2 E2E tests for token format and edge cases.
 */
class TokenEdgeCasesE2ETest extends WebTestCase
{
    /** Tests that a valid token renders the submit page when PGP key is found. */
    public function testValidTokenFormatRendersSubmitPage(): void
    {
        $client = static::createClient();
        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');
        $client->request('GET', '/submit/' . $token);

        // With mock PgpKeyService, key is found → submit page renders
        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('Send Encrypted Message', $html);
    }

    /** Tests that a token with invalid characters is rejected (404 from routing). */
    public function testTokenWithInvalidCharactersIsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/submit/!!!invalid-base64!!!');

        $response = $client->getResponse();
        self::assertSame(404, $response->getStatusCode());
    }

    /** Tests that a token with wrong version byte is rejected. */
    public function testTokenWithWrongVersionIsRejected(): void
    {
        $client = static::createClient();
        $token = rtrim(strtr(base64_encode('v1' . random_bytes(50)), '+/', '-_'), '=');
        $client->request('GET', '/submit/' . $token);

        $response = $client->getResponse();
        self::assertTrue($response->isRedirect('/'));
    }

    /** Tests that message submission with empty body returns 400. */
    public function testMessageSubmissionWithEmptyBodyReturns400(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            ''
        );

        self::assertResponseStatusCodeSame(400);
    }

    /** Tests that message submission with large payload doesn't crash. */
    public function testMessageSubmissionWithLargePayload(): void
    {
        $client = static::createClient();

        $largePayload = json_encode([
            'token' => 'test-token',
            'encryptedMessage' => str_repeat('A', 1024 * 1024),
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $largePayload
        );

        self::assertNotSame(500, $client->getResponse()->getStatusCode());
    }

    /** Tests that message submission without content-type returns 400. */
    public function testMessageSubmissionWithoutContentType(): void
    {
        $client = static::createClient();
        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            [],
            '{"token":"test","encryptedMessage":"test"}'
        );

        self::assertResponseStatusCodeSame(400);
    }

    /** Tests that token path traversal attempt is blocked. */
    public function testTokenPathTraversalAttempt(): void
    {
        $client = static::createClient();
        $client->request('GET', '/submit/../../../etc/passwd');

        $response = $client->getResponse();
        self::assertNotSame(200, $response->getStatusCode());
    }

    /** Tests that token XSS attempt is blocked. */
    public function testTokenXssAttempt(): void
    {
        $client = static::createClient();
        $client->request('GET', '/submit/<script>alert(1)</script>');

        $response = $client->getResponse();
        self::assertTrue($response->isRedirect('/') || $response->getStatusCode() === 404);
    }
}
