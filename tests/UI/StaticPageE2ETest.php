<?php

namespace App\Tests\UI;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * V2 E2E tests for static pages (/about, /privacy).
 *
 * Tests page content, navigation, footer, and accessibility.
 */
class StaticPageE2ETest extends WebTestCase
{
    /** Tests that the about page returns 200 and has proper content. */
    public function testAboutPageRendersCorrectly(): void
    {
        $client = static::createClient();
        $client->request('GET', '/about');

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        // Should have a heading
        self::assertStringContainsString('<h1', $html);
    }

    /** Tests that the privacy page returns 200 and has proper content. */
    public function testPrivacyPageRendersCorrectly(): void
    {
        $client = static::createClient();
        $client->request('GET', '/privacy');

        self::assertResponseIsSuccessful();

        $html = $client->getResponse()->getContent();

        // Should have a heading
        self::assertStringContainsString('<h1', $html);
    }

    /** Tests that all static pages have navigation. */
    public function testStaticPagesHaveNavigation(): void
    {
        $client = static::createClient();

        foreach (['/about', '/privacy'] as $path) {
            $client->request('GET', $path);
            $html = $client->getResponse()->getContent();

            // Nav should be present
            self::assertStringContainsString('<nav', $html, "Page $path missing nav");
        }
    }

    /** Tests that all static pages have a footer. */
    public function testStaticPagesHaveFooter(): void
    {
        $client = static::createClient();

        foreach (['/about', '/privacy'] as $path) {
            $client->request('GET', $path);
            $html = $client->getResponse()->getContent();

            // Footer should be present
            self::assertStringContainsString('<footer', $html, "Page $path missing footer");
        }
    }

    /** Tests that static pages have proper meta tags. */
    public function testStaticPagesHaveMetaTags(): void
    {
        $client = static::createClient();
        $client->request('GET', '/about');

        $html = $client->getResponse()->getContent();

        // Should have charset meta
        self::assertStringContainsString('charset=', $html);
        // Should have viewport meta for responsive design
        self::assertStringContainsString('viewport', $html);
    }
}
