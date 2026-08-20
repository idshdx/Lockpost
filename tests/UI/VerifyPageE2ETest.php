<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V2 E2E tests for the verification workflow.
 */
class VerifyPageE2ETest extends WebTestCase
{
    /** Tests that the verify page returns 200 and renders the form. */
    public function testVerifyPageRendersForm(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('data-controller="verify"', $html);
        self::assertStringContainsString('data-action="submit->verify#verify"', $html);
    }

    /** Tests that the verify page has both signed message and public key inputs. */
    public function testVerifyPageHasRequiredInputs(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('verify_signature_form[signed_message]', $html);
        self::assertStringContainsString('verify_signature_form[public_key]', $html);
    }

    /** Tests that the verify page has a pre-filled server public key. */
    public function testVerifyPagePreFillsServerPublicKey(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('-----BEGIN PGP PUBLIC KEY BLOCK-----', $html);
    }

    /** Tests that the verify page has a result feedback area. */
    public function testVerifyPageHasResultFeedbackArea(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('data-verify-target="result"', $html);
        self::assertStringContainsString('role="alert"', $html);
    }

    /** Tests that the verify page has a loading indicator. */
    public function testVerifyPageHasLoadingIndicator(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('data-verify-target="loading"', $html);
        self::assertStringContainsString('aria-live="polite"', $html);
    }

    /** Tests that the verify page has clipboard copy and download buttons. */
    public function testVerifyPageHasClipboardAndDownloadButtons(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('data-controller="clipboard"', $html);
        self::assertStringContainsString('data-clipboard-target="source"', $html);
        self::assertStringContainsString('href="/server-key"', $html);
    }

    /** Tests that submitting an empty verification form redirects back to /verify. */
    public function testVerifyFormEmptySubmissionRedirectsBack(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[action*="verify"]')->form();
        $client->submit($form);

        // Form submission redirects back to /verify (302)
        self::assertTrue($client->getResponse()->isRedirect('/verify'));
    }

    /** Tests that the verify page heading has proper accessible labelling. */
    public function testVerifyPageHasAccessibleHeading(): void
    {
        $client = static::createClient();
        $client->request('GET', '/verify');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('<h1', $html);
        self::assertStringContainsString('id="page-heading"', $html);
        self::assertStringContainsString('aria-labelledby="page-heading"', $html);
    }
}
