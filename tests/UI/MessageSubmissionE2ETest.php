<?php

namespace App\Tests\UI;

use App\Service\TokenLinkService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E2E tests for the message submission workflow.
 *
 * Uses the test-only PgpKeyServiceTest mock that returns a precomputed key
 * for test@example.com, so the full submit page renders.
 */
class MessageSubmissionE2ETest extends WebTestCase
{
    private function getSubmitUrl(): string
    {
        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('recipient@example.com');
        return '/submit/' . $token;
    }

    /** Tests that a valid token renders the submit page (200) when PGP key is found. */
    public function testValidTokenWithPgpKeyRendersSubmitPage(): void
    {
        $client = static::createClient();
        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');
        $client->request('GET', '/submit/' . $token);

        // With mock PgpKeyService, key is found → submit page renders
        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('Send Encrypted Message', $html);
        self::assertStringContainsString('data-controller="submit"', $html);
        self::assertStringContainsString('data-submit-public-key-value=', $html);
    }

    /** Tests that an invalid token redirects to home with a flash message. */
    public function testInvalidTokenRedirectsToHome(): void
    {
        $client = static::createClient();
        $client->request('GET', '/submit/invalid-token-xyz');

        $response = $client->getResponse();

        self::assertTrue($response->isRedirect('/'));

        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('role="alert"', $html);
    }

    /** Tests that submitting a message with missing recipient returns 400. */
    public function testPostMessageWithMissingRecipientReturns400(): void
    {
        $client = static::createClient();

        $payload = json_encode([
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        );

        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    /** Tests that submitting a message with invalid JSON returns 400. */
    public function testPostMessageWithInvalidJsonReturns400(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            'not-valid-json{{{'
        );

        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    /** Tests that submitting a message with missing token returns 400. */
    public function testPostMessageWithMissingTokenReturns400(): void
    {
        $client = static::createClient();

        $payload = json_encode([
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        );

        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    /** Tests that submitting a message with malformed token returns 400. */
    public function testPostMessageWithMalformedTokenReturns400(): void
    {
        $client = static::createClient();

        $payload = json_encode([
            'token' => '!!!invalid-base64!!!',
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        );

        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    /** Tests that submitting a message with invalid CSRF returns 400. */
    public function testPostMessageWithInvalidCsrfReturns400(): void
    {
        $client = static::createClient();

        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('recipient@example.com');

        $payload = json_encode([
            'token' => $token,
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
            '_csrf_token' => 'invalid-csrf-token',
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        );

        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    /** Tests that the submit endpoint requires JSON content type. */
    public function testPostMessageRequiresJsonContentType(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/x-www-form-urlencoded'],
            'token=test&encryptedMessage=test'
        );

        self::assertResponseStatusCodeSame(400);
    }
}
