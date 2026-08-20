<?php

namespace App\EventListener;

use Symfony\Component\HttpKernel\Event\ResponseEvent;

/**
 * Adds security headers to every HTTP response.
 *
 * Headers added:
 * - X-Robots-Tag: noindex, nofollow — prevents search engine indexing
 * - X-Content-Type-Options: nosniff — prevents MIME type sniffing
 * - X-Frame-Options: DENY — prevents clickjacking
 * - Referrer-Policy: strict-origin-when-cross-origin — limits referrer leakage
 */
class SecurityHeadersListener
{
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
