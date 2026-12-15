<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Architecture

[Documentation index](README.md) · [Package README](../README.md)

```mermaid
flowchart LR
    API["API operations and console commands"] --> R["FirecrawlConnectionResolver"]
    R --> F["FirecrawlClientFactoryInterface"]
    F --> FC["Firecrawl instance"]
    API --> Q["symfony-job-queue Job"]
    Q --> P["Job processors"]
    P --> F
    P --> I["PageImporterInterface (application)"]
    P --> C["file-converter connection"]
```

## Service wiring

`FirecrawlBundle::loadExtension()` imports [`config/services.yaml`](../config/services.yaml), which autowires and autoconfigures the namespace `Dmstr\Firecrawl\` without the bundle class, entities, API resources, the per-connection client, the exceptions, the health clients, the value object `Crawl\CrawlProfile`, `Crawl\UrlClassifier` and `Testing/`. The application's `_instanceof` rules do not reach these services, so the file declares its own:

| Interface | Tag | For |
|---|---|---|
| `Dmstr\OpenApiJsonSchema\Interface\SchemaProviderInterface` | `dmstr_openapi_json_schema.provider` | the schema branches of `configJson` |
| `Dmstr\ApiConfiguration\Extension\ApiExtensionInterface` | `dmstr_api_configuration.extension` | the connection types |
| `Dmstr\SymfonyJobQueue\Service\Job\JobProcessorInterface` | `dmstr.job_queue.processor` | the job processors |

Further services:

- `FirecrawlClientFactoryInterface` is an alias of `FirecrawlClientFactory`, the seam for the [fake client](client.md#fake-client-for-application-tests).
- `ConnectionSeedCommand` gets the parameters `dmstr_firecrawl.seed.base_url` and `dmstr_firecrawl.seed.api_key`.
- `Onboarding\FormStore` uses the cache pool `cache.app`.
- `FirecrawlPermissions` carries the five `za7_core.permission` tags, see [permissions.md](permissions.md).
- Services that log receive the Monolog channel `firecrawl` through the binding `$firecrawlLogger`.

The job processors are `FirecrawlJobScanJobProcessor` (`firecrawl_job_scan`), `FirecrawlJobImportJobProcessor` (`firecrawl_job_import`) and `CrawlCommandJobProcessor` (`crawl_profile_discover`, `crawl_profile_crawl`, `crawl_profile_import`).

## Input schemas

The input schemas of the bundle's operations are found by its own `OperationInputSchemaResolver`, the service `dmstr_firecrawl.input_schema_resolver` with the tag `dmstr_openapi_json_schema.input_resolver` (priority 10), which joins the resolver chain of dmstr/openapi-json-schema-bundle. The OpenAPI `requestBody` and `State\InputBodyValidator` therefore read the same file:

- `config/schemas/<operation-with-dashes>-input.json` for the Doctrine-less resources, e.g. operation `firecrawl_scrape` → `config/schemas/firecrawl-scrape-input.json`;
- `src/Entity/**/<Entity>/<verb>.input.json` for entities, e.g. operation `firecrawl_job_start` → `src/Entity/Refs/FirecrawlJob/start.input.json`.

## Custom action marker

The action operations carry `extraProperties: ['custom_action' => true]` (`Dmstr\ApiPlatformUtils\Metadata\CustomAction::MARKER`), so dmstr/api-platform-utils-bundle lists them in `/api/docs.jsonld` as `schema:Action` with the operation name as `hydra:title`: `firecrawl_scrape`, `firecrawl_map`, `firecrawl_crawl`, `firecrawl_batch_scrape`, `firecrawl_job_sync`, `firecrawl_job_scan`, `firecrawl_job_import`, `crawl_profile_discover`, `crawl_profile_crawl` and `crawl_profile_import`. The job start `POST /api/refs/firecrawl_jobs` is an ordinary create operation.

See also: [configuration.md](configuration.md), [client.md](client.md), [jobs.md](jobs.md)
