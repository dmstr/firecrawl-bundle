<!-- file generated with AI assistance: Claude Code - 2026-10-02 23:51:30 UTC -->

# dmstr/firecrawl-bundle

[![Packagist](https://img.shields.io/packagist/v/dmstr/firecrawl-bundle)](https://packagist.org/packages/dmstr/firecrawl-bundle) [![Tests](https://github.com/dmstr/firecrawl-bundle/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/firecrawl-bundle/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/firecrawl-bundle)](LICENSE)

Symfony bundle for self-hosted [Firecrawl](https://github.com/firecrawl/firecrawl) instances (REST API v2). It adds the connection types `firecrawl` and `file-converter` to [dmstr/api-configuration-bundle](https://github.com/dmstr/api-configuration-bundle), so instances are managed like every other connection, and builds on them: pass-through API resources, a job reference table, crawl profiles for whole websites with login and document file conversion, and MCP tools that help an agent plan a crawl. Crawled pages go into the application's own document store through a port the application implements.

## Installation

Requirements: PHP >= 8.5 with `ext-dom` and `ext-mbstring`, Symfony 7.4 with SecurityBundle, MonologBundle, Messenger and ExpressionLanguage, API Platform 4.4, Doctrine ORM 3 with DoctrineMigrationsBundle, PostgreSQL, and the dmstr bundles [api-configuration-bundle](https://github.com/dmstr/api-configuration-bundle), [api-platform-utils-bundle](https://github.com/dmstr/api-platform-utils-bundle), [openapi-json-schema-bundle](https://github.com/dmstr/openapi-json-schema-bundle) and [symfony-job-queue-bundle](https://github.com/dmstr/symfony-job-queue-bundle), installed as dependencies.

```bash
composer require dmstr/firecrawl-bundle
php bin/console doctrine:migrations:migrate
```

Symfony Flex registers the bundle. Without Flex, add it and the dmstr bundles it needs to `config/bundles.php`, this bundle after the other four:

```php
Dmstr\OpenApiJsonSchema\OpenApiJsonSchemaBundle::class => ['all' => true],
Dmstr\ApiPlatformUtils\ApiPlatformUtilsBundle::class => ['all' => true],
Dmstr\ApiConfiguration\ApiConfigurationBundle::class => ['all' => true],
Dmstr\SymfonyJobQueue\SymfonyJobQueueBundle::class => ['all' => true],
Dmstr\Firecrawl\FirecrawlBundle::class => ['all' => true],
```

The bundle registers its Doctrine mapping, API Platform paths, migrations and the Monolog channel `firecrawl` itself.

## Configuration

The container compiles only when the application aliases the import port to its own implementation ([docs/import.md](docs/import.md)):

```yaml
# config/services.yaml
services:
    Dmstr\Firecrawl\Import\PageImporterInterface: '@App\Import\FirecrawlPageImporter'
```

The bundle's own tree, `dmstr_firecrawl.seed`, is optional and only feeds the seed command. The bundles it builds on need the encryption key of dmstr/api-platform-utils-bundle, the parameter `app.oauth.redirect_uri`, `api_platform.serializer.hydra_prefix: true` and a Messenger worker; [docs/configuration.md](docs/configuration.md) lists them with snippets.

| Environment variable | Purpose |
|---|---|
| `CREDENTIALS_ENCRYPTION_KEY` | key of dmstr/api-platform-utils-bundle (`dmstr_api_platform_utils.credential_encryption.key`); encrypts the Firecrawl API keys and the crawl profile logins |

Every operation checks a permission attribute, not a role:

| Permission | Grants |
|---|---|
| `firecrawl:passthru:execute` | the four pass-through operations under `/api/firecrawl` |
| `firecrawl:job:read` | reading the job reference table |
| `firecrawl:job:write` | starting, syncing, scanning and importing jobs |
| `firecrawl:onboarding:use` | the four crawl onboarding MCP tools |
| `firecrawl:profile:manage` | crawl profiles and their URL lists |

The application needs a security voter that decides these attributes. Without one, every authenticated request gets 403, administrators included. [docs/permissions.md](docs/permissions.md) describes the voter contract and shows a minimal voter.

## Usage

```bash
# Create the connection to the Firecrawl instance
bin/console firecrawl:connection:seed --url=https://firecrawl.example.org --api-key="$FIRECRAWL_API_KEY"

# Scrape one page and print the answer
bin/console firecrawl:scrape https://www.example.org/ --body='{"formats": ["markdown"]}'

# Crawl a site, refresh the job until it is completed, then import its pages
bin/console firecrawl:jobs:start crawl https://www.example.org/ --options='{"limit": 50}'
bin/console firecrawl:jobs:sync <id>
bin/console firecrawl:jobs:import <id> <collection>
```

| Entry point | Purpose |
|---|---|
| `POST /api/firecrawl/scrape`, `/map`, `/crawl`, `/batch_scrape` | forward a request to Firecrawl and return its answer |
| `/api/refs/firecrawl_jobs` | job reference table: start, `{id}/sync`, `scan`, `{id}/import` |
| `/api/admin/crawl_profiles` | crawl profiles with the actions `{id}/discover`, `{id}/crawl`, `{id}/import` |
| `GET /api/admin/crawl_url_lists` | URL list of the latest discover per profile |
| `crawl_sample_start`, `crawl_sample_analyze`, `crawl_map_site`, `crawl_onboarding_reply` | crawl onboarding MCP tools |
| `firecrawl:*`, `app:crawl:*` | 15 console commands, see [docs/console-commands.md](docs/console-commands.md) |
| `Dmstr\Firecrawl\Client\FirecrawlClientFactoryInterface` | Firecrawl v2 client for one connection |

## Features

- Connection types `firecrawl` and `file-converter` with schema, health probe and idempotent seed commands ([docs/connections.md](docs/connections.md))
- Firecrawl v2 client per connection, with an SSRF guard on continuation links ([docs/client.md](docs/client.md))
- Synchronous pass-through of scrape, map, crawl and batch scrape, with console twins ([docs/pass-through.md](docs/pass-through.md))
- Job reference table that starts, refreshes and discovers jobs on the instances ([docs/jobs.md](docs/jobs.md))
- Import of a completed crawl or batch scrape, one document per page, created, replaced or skipped ([docs/import.md](docs/import.md))
- Crawl profiles: link walk, form login, excluded page elements and document files converted to Markdown, as background jobs ([docs/crawl-profiles.md](docs/crawl-profiles.md))
- Read-only MCP tools that analyse sample pages and propose a crawl plan ([docs/crawl-onboarding.md](docs/crawl-onboarding.md))
- Permission attributes instead of roles, declared at a container tag ([docs/permissions.md](docs/permissions.md))
- Scriptable fake client, so application tests never contact an instance ([docs/client.md](docs/client.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
