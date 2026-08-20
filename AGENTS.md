# AGENTS.md — Lockpost (sym-pgp-ony)

<!-- bmad:context -->
<!-- Verified 2026-08-18 against 077fa82. Managed by bmad-project-context; edits inside this block are replaced on refresh. Keep anything you want preserved outside the markers. -->

## lockpost

Shareable-link PGP messaging. PHP 8.4, Symfony 7.4, OpenPGP.js (browser), GnuPG/PECL gnupg (server). NGINX + PHP-FPM, MailHog locally. Docker + Docker Compose. PHPUnit 11. No message persistence. Planning and deeper docs live in `docs/`.

## Policy

- Never change crypto behavior silently.
- Never touch key material, `config/pgp`, or passphrase handling unless explicitly asked.
- Never introduce tracking, cookies, storage, or outbound telemetry.
- Never run external installers or curl random scripts.

## Where things are

- Entry point: `public/index.php`
- Controllers: `src/Controller/` — thin, delegate to services
- Services: `src/Service/` — own crypto, tokens, HTTP clients
- PGP config: `config/pgp/` (gitignored) — key material
- Tests: `tests/` — PHPUnit 11, service and controller tests
- Templates: `templates/` — Twig templates
- Docker: `docker/` — nginx and PHP configurations
- Scripts: `scripts/` — PGP setup and initialization

## Running and verifying

- Run app: `docker compose up --build -d` — starts nginx (port 8080), php, mailhog (port 8025)
- Install deps: `docker compose exec php composer install --no-scripts`
- Frontend assets: `docker compose exec php php bin/console importmap:require @hotwired/stimulus openpgp && docker compose exec php php bin/console importmap:install`
- Generate PGP keys: `docker compose exec php bash /var/www/app/scripts/init-pgp.sh --with-passphrase your-secure-passphrase`
- Fix permissions: `docker compose exec php bash -c "chown -R www-data:www-data /var/www/app/var/ /var/www/app/config/pgp/"`
- Smoke test: `docker compose exec php php bin/phpunit tests/BootstrapTest.php --no-coverage`
- Full test suite: `docker compose exec php php bin/phpunit --no-coverage`
- Clear cache: `docker compose exec php php bin/console cache:clear`

## Conventions that differ from defaults

- Always use `docker compose exec php bash -c "..."` wrapper for paths to avoid Windows path mangling
- Controllers must be thin; all business logic in services
- All public methods must have PHPDoc type hints
- Use `readonly` properties where appropriate
- Exception messages must be user-friendly, never expose raw GPG/system errors
- Type declarations required for all function parameters and return types

## Known pitfalls

- PGP operations can fail silently — always check return values and log failures
- Token validation must handle both v1 (legacy, AES-256-CBC + HMAC) and v2 (current, Sodium XChaCha20-Poly1305) formats
- Rate limiting on `/message/submit` — abuse prevention is critical
- Key-server lookups can fail — handle gracefully with fallback behavior
- Server private key must remain passphrase-protected outside local dev
- No message storage — never add persistence without explicit product decision
- Client-side encryption only — server never sees plaintext
- Always validate email format server-side even if browser also checks
- Agents repeatedly try to expose raw GPG errors — always map to generic user-facing messages

<!-- /bmad:context -->
