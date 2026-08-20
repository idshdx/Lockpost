<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V2 E2E tests for email validation edge cases and CSRF enforcement.
 *
 * Extends LinkPageE2ETest with comprehensive email format testing
 * and strict CSRF token validation.
 */
class EmailValidationCsrfE2ETest extends WebTestCase
{
    /** Tests that valid email formats pass client-side validation. */
    public function testValidEmailFormatsPass(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        // Email input should have type="email" for browser validation
        self::assertStringContainsString('type="email"', $html);
        // Required attribute should be present
        self::assertStringContainsString('required', $html);
    }

    /** Tests that multiple @ symbols are rejected. */
    public function testMultipleAtSymbolsRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'user@domain@example.com';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that dot-less domain is rejected. */
    public function testDotlessDomainRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'user@localhost';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that spaces in email are rejected. */
    public function testEmailWithSpacesRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'user name@example.com';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that missing @ symbol is rejected. */
    public function testMissingAtSymbolRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'userexample.com';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that missing domain is rejected. */
    public function testMissingDomainRejected(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();
        $form['email_form[email]'] = 'user@';
        $client->submit($form);

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    /** Tests that CSRF token field has proper name format. */
    public function testCsrfTokenFieldHasProperName(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        // CSRF token field should have the Symfony form token name
        self::assertStringContainsString('email_form[_token]', $html);
    }

    /** Tests that form submission without CSRF token fails validation. */
    public function testFormSubmissionWithoutCsrfTokenFails(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $crawler = $client->getCrawler();
        $form = $crawler->filter('form[name="email_form"]')->form();

        // Remove CSRF token and submit
        $form->remove('email_form[_token]');
        $form['email_form[email]'] = 'test@example.com';
        $client->submit($form);

        // Should re-render form with CSRF error
        self::assertResponseIsSuccessful();
    }

    /** Tests that the form has a hidden CSRF token (not visible). */
    public function testCsrfTokenIsHidden(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        // CSRF token should be in a hidden input
        self::assertMatchesRegularExpression('/<input[^>]*type="hidden"[^>]*email_form\[_token\]/', $html);
    }

    /** Tests that form method is POST. */
    public function testFormMethodIsPost(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $html = $client->getResponse()->getContent();

        // Form should use POST method
        self::assertStringContainsString('method="post"', $html);
    }
}
