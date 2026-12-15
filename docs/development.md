<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

The PHPUnit configuration `phpunit.dist.xml` has two suites:

- `unit` (`tests/Unit`): no kernel, no database.
- `integration` (`tests/Integration`): boots the test kernel `tests/Kernel/TestKernel.php`, a minimal host application with the dependency bundles, `FakeFirecrawlClientFactory` as client factory, the in-memory `PageImporterInterface` `tests/Fixtures/InMemoryPageImporter.php`, header-based test authentication (`X-Test-Roles`, `X-Test-User`, `X-Test-Auth: anonymous`) and a test permission voter that follows the contract in [permissions.md](permissions.md). Tests in the group `database` need PostgreSQL from `DATABASE_URL` (default in `phpunit.dist.xml`); their schema comes from the migrations, the bundle's own ones included.

The repository has no container setup; the tests need PHP 8.5 with `pdo_pgsql` and, for the group `database`, a PostgreSQL 18 server:

```bash
composer install
vendor/bin/phpunit --testsuite unit
vendor/bin/phpunit --testsuite integration --exclude-group database
# with a PostgreSQL server:
DATABASE_URL='postgresql://app:app@127.0.0.1:5432/firecrawl_test?serverVersion=18&charset=utf8' vendor/bin/phpunit
```

No test contacts a Firecrawl instance, except the smoke test in the group `live` (`tests/Unit/Live/FirecrawlLiveTest.php`), which is skipped unless `FIRECRAWL_LIVE_URL` and `FIRECRAWL_LIVE_API_KEY` are set:

```bash
FIRECRAWL_LIVE_URL=https://firecrawl.example.org FIRECRAWL_LIVE_API_KEY=fc-... \
    vendor/bin/phpunit --group live
```

`phpunit.dist.xml` fails on deprecations, notices and warnings raised in or through `src/`, but ignores indirect deprecations that third-party code raises in third-party code.

CI is the GitHub Action `.github/workflows/tests.yml` (PHP 8.5, a PostgreSQL 18 service container), which runs `composer validate --strict` and both suites for pushes to `main`, `master` and `feature/**` and for pull requests. The live test never runs in CI.

See also: [client.md](client.md), [migrations.md](migrations.md)
