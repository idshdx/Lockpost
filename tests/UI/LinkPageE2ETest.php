<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * E2E tests for the homepage form and link generation workflow.
 *
 * Uses the test-only PgpKeyServiceTest mock that returns a precomputed key
 * for test@example.com, so the full link generation workflow renders.
 */
class LinkPageE2ETest extends WebTestCase
{
    /** Tests that submitting a known email generates a secure link page (200). */
    public function testEmailSubmissionWithPgpKeyGeneratesLinkPage(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        self::assertResponseIsSuccessful();

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'test@example.com';
        $client->submit($form);

        // With mock PgpKeyService, key is found → link page renders (200)
        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        // Should contain the secure link input
        self::assertStringContainsString('Your Secure Link is Ready', $html);
        self::assertStringContainsString('data-clipboard-target="source"', $html);
        self::assertStringContainsString('http://localhost/submit/', $html);
    }

    /** Tests that the homepage form has proper CSRF protection. */
    public function testHomepageFormContainsCsrfToken(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('name="email_form[_token]"', $html);
    }

    /** Tests that the homepage has proper heading structure. */
    public function testHomepageHasProperHeadingStructure(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        self::assertSame(1, substr_count($html, '<h1'));
    }

    /** Tests that the homepage form has an accessible name. */
    public function testHomepageFormHasAccessibleName(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        preg_match_all('/<form\b[^>]*>/i', $html, $matches);

        self::assertNotEmpty($matches[0], 'Expected at least one form element');

        foreach ($matches[0] as $formTag) {
            $hasAccessibleName = (
                stripos($formTag, 'aria-labelledby=') !== false ||
                stripos($formTag, 'aria-label=') !== false
            );
            self::assertTrue($hasAccessibleName, "Form lacks accessible name: $formTag");
        }
    }

    /** Tests that the homepage form has proper email input validation. */
    public function testHomepageFormHasEmailValidation(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('type="email"', $html);
    }

    /** Tests that submitting an invalid email shows a validation error. */
    public function testInvalidEmailSubmissionShowsValidationError(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'not-an-email';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that submitting an empty email shows validation error. */
    public function testEmptyEmailSubmissionShowsValidationError(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = '';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        self::assertStringContainsString('aria-invalid="true"', $html);
    }
}
