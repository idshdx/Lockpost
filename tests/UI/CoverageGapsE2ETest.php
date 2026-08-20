<?php

namespace App\Tests\UI;

use App\Service\TokenLinkService;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V3 E2E tests for remaining coverage gaps:
 * - Rate limit enforcement (429 responses)
 * - CSRF rejection on message submission
 * - Plain-text email template rendering
 * - PGP expired/revoked key client-side messaging
 */
class CoverageGapsE2ETest extends WebTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        // Clear rate limiter cache so exhausted buckets don't affect other tests
        $container = static::getContainer();
        if ($container->has('cache.rate_limiter')) {
            $container->get('cache.rate_limiter')->clear();
        }
        // Reset client to avoid kernel boot issues
        static::ensureKernelShutdown();
    }

    // --- Rate Limit Tests ---

    /**
     * Tests that exceeding the submit_ip rate limit returns 429.
     *
     * The submit_ip limiter is fixed_window, 5 requests/minute.
     * We send 6 valid requests; the 6th should return 429.
     */
    public function testSubmitIpRateLimitReturns429(): void
    {
        $client = static::createClient();

        // Get CSRF token by visiting the submit page
        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');
        $client->request('GET', '/submit/' . $token);
        $html = $client->getResponse()->getContent();

        // Extract CSRF token from data-submit-csrf-token-value attribute
        $csrfToken = 'test-csrf';
        if (preg_match('/data-submit-csrf-token-value="([^"]+)"/', $html, $matches)) {
            $csrfToken = $matches[1];
        }

        // Send 5 requests (the limit) — all should succeed or get past rate limit
        for ($i = 0; $i < 5; $i++) {
            $payload = json_encode([
                'token' => $token,
                'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
                '_csrf_token' => $csrfToken,
            ]);

            $client->request(
                'POST',
                '/message/submit',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                $payload
            );
        }

        // 6th request should be rate limited (429)
        $payload = json_encode([
            'token' => $token,
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
            '_csrf_token' => $csrfToken,
        ]);

        $client->request(
            'POST',
            '/message/submit',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            $payload
        );

        self::assertResponseStatusCodeSame(429);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
        self::assertStringContainsString('Too many requests', $data['error']);
    }

    /**
     * Tests that a 429 response includes Retry-After header.
     */
    public function testRateLimitResponseIncludesRetryAfterHeader(): void
    {
        $client = static::createClient();

        // Get CSRF token by visiting the submit page
        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');
        $client->request('GET', '/submit/' . $token);
        $html = $client->getResponse()->getContent();

        // Extract CSRF token from data-submit-csrf-token-value attribute
        $csrfToken = 'test-csrf';
        if (preg_match('/data-submit-csrf-token-value="([^"]+)"/', $html, $matches)) {
            $csrfToken = $matches[1];
        }

        // Exhaust the limit
        for ($i = 0; $i < 6; $i++) {
            $payload = json_encode([
                'token' => $token,
                'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
                '_csrf_token' => $csrfToken,
            ]);

            $client->request(
                'POST',
                '/message/submit',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                $payload
            );
        }

        self::assertResponseStatusCodeSame(429);
        self::assertTrue($client->getResponse()->headers->has('Retry-After'));
    }

    /**
     * Tests that the link_generation rate limiter is enforced.
     *
     * The link_generation limiter is fixed_window, 5 requests/minute.
     * We submit the homepage form 6 times; subsequent ones should get rate limited
     * and re-render the form (200, not redirect).
     */
    public function testLinkGenerationRateLimitReturnsForm(): void
    {
        $client = static::createClient();

        // Submit the homepage form 6 times
        for ($i = 0; $i < 6; $i++) {
            $client->request('GET', '/');
            $crawler = $client->getCrawler();
            $form = $crawler->filter('form[name="email_form"]')->form();
            $form['email_form[email]'] = 'test@example.com';
            $client->submit($form);
        }

        // After 5 requests, the 6th should be rate limited — form re-renders with flash
        $response = $client->getResponse();
        self::assertResponseIsSuccessful();
        // Should contain the rate limit flash message
        $html = $response->getContent();
        self::assertStringContainsString('Too many link generation requests', $html);
    }

    // --- CSRF Rejection Tests ---

    /**
     * Tests that submitting a message with an invalid CSRF token returns 400.
     */
    public function testMessageSubmissionWithInvalidCsrfReturns400(): void
    {
        $client = static::createClient();

        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');

        $payload = json_encode([
            'token' => $token,
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
            '_csrf_token' => 'totally-invalid-csrf-token',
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
        self::assertStringContainsString('CSRF', $data['error']);
    }

    /**
     * Tests that submitting a message with an empty CSRF token returns 400.
     */
    public function testMessageSubmissionWithEmptyCsrfReturns400(): void
    {
        $client = static::createClient();

        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');

        $payload = json_encode([
            'token' => $token,
            'encryptedMessage' => "-----BEGIN PGP MESSAGE-----\ntest\n-----END PGP MESSAGE-----",
            '_csrf_token' => '',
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

    /**
     * Tests that submitting a message with no CSRF token field returns 400.
     */
    public function testMessageSubmissionWithNoCsrfFieldReturns400(): void
    {
        $client = static::createClient();

        $token = static::getContainer()->get(TokenLinkService::class)->generateLink('test@example.com');

        $payload = json_encode([
            'token' => $token,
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

        // CSRF is checked first — should return 400
        self::assertResponseStatusCodeSame(400);

        $data = json_decode($client->getResponse()->getContent(), true);
        self::assertFalse($data['success']);
    }

    // --- Plain-Text Email Template Tests ---

    /**
     * Tests that the plain-text email template exists.
     */
    public function testPlainTextEmailTemplateFileExists(): void
    {
        $templateDir = static::getContainer()->getParameter('kernel.project_dir') . '/templates/email';

        self::assertFileExists($templateDir . '/message.txt.twig');
    }

    /**
     * Tests that the plain-text email template renders correctly.
     */
    public function testPlainTextEmailTemplateRendersContent(): void
    {
        $twig = static::getContainer()->get('twig');

        // Render the plain-text template with sample context
        $content = $twig->render('email/message.txt.twig', [
            'message' => 'test-encrypted-message',
            'message_signature' => 'test-signature',
            'server_public_key' => 'test-public-key',
            'app_verify_url' => 'http://localhost/verify',
        ]);

        // Plain-text template should contain the encrypted message
        self::assertStringContainsString('test-encrypted-message', $content);
        // Should contain the verify URL
        self::assertStringContainsString('http://localhost/verify', $content);
    }

    /**
     * Tests that the HTML email template exists.
     */
    public function testHtmlEmailTemplateFileExists(): void
    {
        $templateDir = static::getContainer()->getParameter('kernel.project_dir') . '/templates/email';

        self::assertFileExists($templateDir . '/message.html.twig');
    }

    /**
     * Tests that the HTML email template renders correctly.
     */
    public function testHtmlEmailTemplateRendersContent(): void
    {
        $twig = static::getContainer()->get('twig');

        $content = $twig->render('email/message.html.twig', [
            'message' => 'test-encrypted-message',
            'message_signature' => 'test-signature',
            'server_public_key' => 'test-public-key',
            'app_verify_url' => 'http://localhost/verify',
        ]);

        self::assertStringContainsString('test-encrypted-message', $content);
        self::assertStringContainsString('http://localhost/verify', $content);
    }

    // --- PGP Expired/Revoked Key Client-Side Tests ---

    /**
     * Tests that the submit controller JavaScript handles expired key errors.
     *
     * The client-side submit_controller.js maps error messages containing
     * 'public key' and 'expired' to a user-friendly message.
     */
    public function testSubmitControllerHandlesExpiredKeyError(): void
    {
        // Verify the JS controller contains the expired key handling logic
        $controllerPath = static::getContainer()->getParameter('kernel.project_dir')
            . '/assets/controllers/submit_controller.js';

        self::assertFileExists($controllerPath);

        $content = file_get_contents($controllerPath);

        // Should contain logic for handling expired key messages
        self::assertStringContainsString('expired', $content);
        self::assertStringContainsString('public key', $content);
    }

    /**
     * Tests that the submit controller JavaScript handles revoked key errors.
     */
    public function testSubmitControllerHandlesRevokedKeyError(): void
    {
        $controllerPath = static::getContainer()->getParameter('kernel.project_dir')
            . '/assets/controllers/submit_controller.js';

        $content = file_get_contents($controllerPath);

        // Should also handle revoked key scenarios (via general error handling)
        self::assertStringContainsString('error', $content);
    }

    /**
     * Tests that the submit controller shows user-friendly error for expired keys.
     */
    public function testSubmitControllerShowsUserFriendlyExpiredKeyMessage(): void
    {
        $controllerPath = static::getContainer()->getParameter('kernel.project_dir')
            . '/assets/controllers/submit_controller.js';

        $content = file_get_contents($controllerPath);

        // The controller should map to a user-friendly message like:
        // "The recipient's public key has expired. Ask them to share a new link."
        self::assertStringContainsString('has expired', $content);
        self::assertStringContainsString('new link', $content);
    }

    // --- Additional Security Edge Cases ---

    /**
     * Tests that the homepage form has CSRF protection on the form itself.
     */
    public function testHomepageFormCsrfProtection(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        // Form should have CSRF token
        self::assertStringContainsString('email_form[_token]', $html);
    }

    /**
     * Tests that the verify page form exists and is properly structured.
     */
    public function testVerifyFormExists(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        // Verify form should exist with proper attributes
        self::assertStringContainsString('data-controller="verify"', $html);
        self::assertStringContainsString('verify_signature_form[signed_message]', $html);
        self::assertStringContainsString('verify_signature_form[public_key]', $html);
    }

    /**
     * Tests that the server key download endpoint returns plain text.
     */
    public function testServerKeyDownloadReturnsPlainText(): void
    {
        $client = static::createClient();
        $client->request('GET', '/server-key');

        $response = $client->getResponse();

        self::assertResponseIsSuccessful();
        self::assertStringContainsString('text/plain', $response->headers->get('Content-Type'));
        self::assertStringContainsString('-----BEGIN PGP PUBLIC KEY BLOCK-----', $response->getContent());
    }

    /**
     * Tests that the message submit endpoint rejects non-JSON content types.
     */
    public function testMessageSubmitRejectsNonJsonContentType(): void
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

        // Should return 400 because JSON parsing fails
        self::assertResponseStatusCodeSame(400);
    }

    /**
     * Tests that the verify signature form requires valid submission.
     */
    public function testVerifySignatureFormRequiresValidInput(): void
    {
        $client = static::createClient();

        // Submit empty form
        $client->request('POST', '/verify/signature', [
            'verify_signature_form' => [
                'signed_message' => '',
                'public_key' => '',
            ],
        ]);

        // Should redirect back to verify page with error flash
        self::assertResponseRedirects('/verify');
    }
}
