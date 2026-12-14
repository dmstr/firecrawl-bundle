<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Configuration

[Documentation index](README.md) · [Package README](../README.md)

## Bundle tree

The tree `dmstr_firecrawl` is optional. Its only branch is the default input of the single connection of `firecrawl:connection:seed`; at runtime every client is built from a connection record, never from this tree.

```yaml
# config/packages/dmstr_firecrawl.yaml
dmstr_firecrawl:
    seed:
        base_url: 'https://firecrawl.example.org'
        api_key: '%env(FIRECRAWL_API_KEY)%'
```

| Key | Default | Meaning |
|---|---|---|
| `seed.base_url` | `''` | default of `--url`; empty means the command seeds nothing without `--file` |
| `seed.api_key` | `''` | default of `--api-key`; empty stores no key |

The bundle sets the container parameters `dmstr_firecrawl.seed.base_url`, `dmstr_firecrawl.seed.api_key` and `dmstr_firecrawl.dir` (the package root, used to find the input schemas).

## What the host application provides

The bundle and the bundles it builds on expect these from the application:

1. **The import port.** Alias `Dmstr\Firecrawl\Import\PageImporterInterface` to a service of the application; without it the container does not compile. See [import.md](import.md).
2. **An encryption key** for dmstr/api-platform-utils-bundle. It encrypts the Firecrawl `api_key` of a connection and the login password of a crawl profile. `bin/console dmstr:generate-encryption-key` prints a new one.
3. **The parameter `app.oauth.redirect_uri`**, which dmstr/api-configuration-bundle injects into its OAuth services.
4. **`api_platform.serializer.hydra_prefix: true`**, because the per-caller discovery filter of dmstr/api-platform-utils-bundle reads the Hydra documentation by its `hydra:` keys; without it `/api/docs.jsonld` is answered without classes. Alternatively switch the filter off with `dmstr_api_platform_utils.discovery.filter_operations_by_security: false`.
5. **The OpenAPI request bodies (optional).** dmstr/openapi-json-schema-bundle ships `OperationInputSchemaDecorator` unregistered. Register it to get the request bodies of the bundle's operations into the OpenAPI document; validation works either way.
6. **A Messenger transport and a running worker** for dmstr/symfony-job-queue-bundle: scan, import and the crawl profile actions run as background jobs.
7. **A firewall.** Put `/api/firecrawl`, `/api/refs/firecrawl_jobs`, `/api/admin/crawl_profiles` and `/api/admin/crawl_url_lists` behind the protected API firewall and require `IS_AUTHENTICATED_FULLY`; each operation then checks its own permission, see [permissions.md](permissions.md).
8. **A writable `var/crawl/`** below `kernel.project_dir`. The crawl profile commands write their output there, and `/api/admin/crawl_url_lists` reads it, so the worker and the web server need the same directory.

```yaml
# config/services.yaml
parameters:
    app.oauth.redirect_uri: 'https://app.example.org/api/oauth/callback'

services:
    Dmstr\Firecrawl\Import\PageImporterInterface: '@App\Import\FirecrawlPageImporter'

    Dmstr\OpenApiJsonSchema\OpenApi\OperationInputSchemaDecorator:
        decorates: api_platform.openapi.factory
        arguments:
            $decorated: '@.inner'
```

```yaml
# config/packages/dmstr_api_platform_utils.yaml
dmstr_api_platform_utils:
    credential_encryption:
        key: '%env(CREDENTIALS_ENCRYPTION_KEY)%'
```

```yaml
# config/packages/api_platform.yaml
api_platform:
    serializer:
        hydra_prefix: true
```

## Environment variables

| Variable | Read by | Purpose |
|---|---|---|
| `CREDENTIALS_ENCRYPTION_KEY` | the application's config, as above | base64 key of `dmstr_api_platform_utils.credential_encryption.key` |
| `CRAWL_USER`, `CRAWL_PASSWORD` | `firecrawl:crawl-profile:import` only | default names of the login variables of a YAML profile, see [crawl-profiles.md](crawl-profiles.md#importing-a-yaml-profile) |

The variables of the live test are listed in [development.md](development.md).

## Logging

Services that log use the Monolog channel `firecrawl`, which the bundle prepends; MonologBundle has to be registered. Route the channel like any other:

```yaml
# config/packages/monolog.yaml
monolog:
    handlers:
        firecrawl:
            type: stream
            path: '%kernel.logs_dir%/firecrawl.log'
            channels: ['firecrawl']
```

## Prepended configuration

The bundle prepends, so the application configures none of it:

| Extension | Prepended |
|---|---|
| `doctrine` | ORM mapping `DmstrFirecrawl` (attributes, `src/Entity`, prefix `Dmstr\Firecrawl\Entity`) |
| `api_platform` | mapping paths `src/Entity` and `src/ApiResource` |
| `doctrine_migrations` | migrations path `migrations/` under the namespace `Dmstr\Firecrawl\Migrations` |
| `framework` | validation mapping `config/validator/ApiConfiguration.xml` (name uniqueness of `firecrawl` connections) |
| `monolog` | channel `firecrawl` |

The onboarding form store uses the cache pool `cache.app`, see [crawl-onboarding.md](crawl-onboarding.md).

See also: [permissions.md](permissions.md), [architecture.md](architecture.md), [connections.md](connections.md)
