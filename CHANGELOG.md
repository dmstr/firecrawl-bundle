<!-- file generated with AI assistance: Claude Code - 2026-11-25 20:35:59 UTC -->

# Changelog

All notable changes to this bundle. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/) and come from the Git tags.

## [Unreleased]

### Changed

- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (configuration, permissions, connections, console commands, client, pass-through, jobs, import, crawl profiles, crawl onboarding, architecture, migrations, upgrading, development). Crawl profiles, the `file-converter` connection type and its seed command, so far only named in the README, are documented in detail now.
- The configuration example uses the environment variable `CREDENTIALS_ENCRYPTION_KEY`, the name `dmstr:generate-encryption-key` of dmstr/api-platform-utils-bundle prints; the README said `CREDENTIAL_ENCRYPTION_KEY`.
- The permission table names `GET /api/admin/crawl_url_lists`, which also requires `firecrawl:profile:manage`.
- The package description and the bundle class docblock name the `file-converter` connection type, the import port, crawl profiles and the onboarding tools.
- The unit tests use English example data.

### Fixed

- `symfony/expression-language` is a direct runtime requirement: every operation uses a `security` expression. It was installed only because dmstr/api-configuration-bundle requires it.

## [0.2.1] - 2026-12-15

### Changed

- Requires `dmstr/openapi-json-schema-bundle` `^0.7.0`; `^0.6` is no longer allowed. It installs only next to the releases of `dmstr/api-configuration-bundle` and `dmstr/symfony-job-queue-bundle` that allow 0.7 as well. Where the bundle queues a job with an operation name (the scan and the import of a Firecrawl job), input that violates the schema is rejected by `dmstr/symfony-job-queue-bundle` with the dependency's `InputValidationException` instead of Symfony's `UnprocessableEntityHttpException`; status code (422) and message are unchanged.

## [0.2.0] - 2026-12-14

Makes the bundle installable next to the current dmstr dependency lines. It is a minor release because the raised minimums drop the old lines: an application that pins one of the older versions stays on 0.1.0. Upgrade: raise the constraint on this bundle and update the four dmstr bundles together with it (`composer update 'dmstr/*'`), set `api_platform.serializer.hydra_prefix: true` (or switch the discovery filter of dmstr/api-platform-utils-bundle off), run `bin/console cache:pool:clear cache.app` after the update as dmstr/api-configuration-bundle 0.8.0 asks, and follow the upgrade notes in the changelogs of those bundles. No migration of this bundle.

### Changed

- **Breaking:** the dmstr dependencies are raised to `dmstr/api-configuration-bundle` `^0.9` (was `^0.7`), `dmstr/api-platform-utils-bundle` `^0.11` (was `^0.6`), `dmstr/openapi-json-schema-bundle` `^0.6` (was `^0.5`) and `dmstr/symfony-job-queue-bundle` `^0.8` (was `^0.6`). What these releases change for clients and hosts is in their changelogs; the parts that reach the bundle's API are listed here.
- The ten action operations of the bundle carry `extraProperties: ['custom_action' => true]` (`Dmstr\ApiPlatformUtils\Metadata\CustomAction::MARKER`): the pass-through operations `POST /api/firecrawl/scrape`, `/map`, `/crawl` and `/batch_scrape`, the job reference actions `POST /api/refs/firecrawl_jobs/{id}/sync`, `/scan` and `/{id}/import`, and the crawl profile actions `POST /api/admin/crawl_profiles/{id}/discover`, `/crawl` and `/import`. dmstr/api-platform-utils-bundle 0.8 and later list an operation as `schema:Action` in `/api/docs.jsonld` only with this marker, so these operations keep `@type` `schema:Action` and their operation name as `hydra:title`, as with the former path heuristic, and admin clients keep listing them as actions. No other operation is marked; the job start `POST /api/refs/firecrawl_jobs` stays an ordinary create operation.
- Discovery documents follow dmstr/api-platform-utils-bundle 0.9 to 0.11: the OpenAPI document, `/api/docs.jsonld`, the entrypoint `/api` and `/api/contexts/Entrypoint` show each caller only the bundle's operations its permissions allow. A caller without the `firecrawl:*` permissions sees fewer or none of the bundle's operations; the operations themselves, their security and their responses are unchanged. Clients reload these documents after login. The filter needs `api_platform.serializer.hydra_prefix: true`; without it `/api/docs.jsonld` is answered without classes.
- The import job (`firecrawl_job_import`) is queued without an operation name, because its job input (`firecrawlJob`, `collection`, `deleteVanished`) is not the request body; dmstr/symfony-job-queue-bundle 0.7 would otherwise validate it against `import.input.json` and reject every import with 422. The scan job (`firecrawl_job_scan`) is still queued with its operation name, so the job queue now validates its input against `scan.input.json` through the input-schema resolver chain. The bundle validates the request bodies itself first, as before, so the endpoints answer as in 0.1.0: malformed JSON 400, a schema violation, an unusable connection or an unimportable job 422, and no job is created.
- The application no longer registers a service `Dmstr\OpenApiJsonSchema\Service\OperationInputSchemaResolver` for the job queue: dmstr/symfony-job-queue-bundle 0.7 takes the `InputSchemaValidator` of dmstr/openapi-json-schema-bundle instead. An existing registration does no harm and can be removed.

### Development

- `tests/Unit/Metadata/CustomActionMarkerTest.php` pins the marked operations; `tests/Integration/CustomActionHydraDocumentationTest.php` proves that they are `schema:Action` in `/api/docs.jsonld` for a caller with all permissions and that a caller with only `firecrawl:job:read` sees none of them.
- The test kernel no longer registers `OperationInputSchemaResolver`.
- `phpunit.dist.xml` ignores indirect deprecations, that is deprecations third-party code raises in third-party code (dmstr/api-platform-utils-bundle 0.11 calls `SplObjectStorage::contains()` and `attach()`, deprecated in PHP 8.5); deprecations raised in or through `src/` still fail the run.

### Requirements

- PHP >= 8.5 with `ext-dom` and `ext-mbstring`, Symfony 7.4, `api-platform/core` >=4.4.8 (^4.4.8), Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL.
- `dmstr/api-configuration-bundle` ^0.9, `dmstr/api-platform-utils-bundle` ^0.11, `dmstr/openapi-json-schema-bundle` ^0.6, `dmstr/symfony-job-queue-bundle` ^0.8.

## [0.1.0] - 2026-11-25

Initial public release.

### Added

- The connection type `firecrawl` of dmstr/api-configuration-bundle (schema branch `schema.json`, health probe, name uniqueness), the Firecrawl v2 client behind `FirecrawlClientInterface` and `FirecrawlClientFactoryInterface`, the connection resolver and the seed command `firecrawl:connection:seed`.
- The connection type `file-converter` with health probe and the seed command `firecrawl:file-converter:seed`.
- Four synchronous pass-through resources under `/api/firecrawl` (scrape, map, crawl, batch scrape) with console twins.
- The job reference table `ref_firecrawl_job` (`Refs\FirecrawlJob`) under `/api/refs/firecrawl_jobs` with start, sync, background scan and background import, and console twins.
- The import of a completed crawl or batch scrape through the port `Import\PageImporterInterface`, which the host application implements.
- Crawl profiles under `/api/admin/crawl_profiles` (discover, crawl and import actions as background jobs, encrypted site login, document files through the `file-converter` connection), the read-only URL list `/api/admin/crawl_url_lists` and the commands `app:crawl:discover`, `app:crawl:run`, `app:crawl:import` and `firecrawl:crawl-profile:import`.
- Four read-only crawl onboarding MCP tools (`crawl_sample_start`, `crawl_sample_analyze`, `crawl_map_site`, `crawl_onboarding_reply`) with boilerplate analysis.
- The permissions `firecrawl:passthru:execute`, `firecrawl:job:read`, `firecrawl:job:write`, `firecrawl:onboarding:use` and `firecrawl:profile:manage`, announced at the container tag `za7_core.permission`; the host application provides the voter.
- The scriptable test seam `Testing\FakeFirecrawlClientFactory`.
- The new baseline migration `Dmstr\Firecrawl\Migrations\Version20261003000000`, which creates `ref_firecrawl_job` in its original form and leaves an existing table unchanged, so installations whose table was created by the host application migrate without changes. The migrations `Version20261003001023`, `Version20261105130000`, `Version20261106120000`, `Version20261106140000` and `Version20261106150000` keep their class names and SQL (PostgreSQL).

### Requirements

- Licence: MIT.
- PHP >= 8.5 with `ext-dom` and `ext-mbstring`, Symfony 7.4, `api-platform/core` >=4.4.8 (^4.4.8), Doctrine ORM 3, Doctrine DBAL 3, PostgreSQL.
- `dmstr/api-configuration-bundle` ^0.7, `dmstr/api-platform-utils-bundle` ^0.6, `dmstr/openapi-json-schema-bundle` ^0.5, `dmstr/symfony-job-queue-bundle` ^0.6.

[Unreleased]: https://github.com/dmstr/firecrawl-bundle/compare/0.2.1...HEAD
[0.2.1]: https://github.com/dmstr/firecrawl-bundle/releases/tag/0.2.1
[0.2.0]: https://github.com/dmstr/firecrawl-bundle/releases/tag/0.2.0
[0.1.0]: https://github.com/dmstr/firecrawl-bundle/releases/tag/0.1.0
