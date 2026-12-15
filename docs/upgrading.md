<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Upgrading

[Documentation index](README.md) · [Package README](../README.md)

Steps for the releases that need action. All other changes are listed in the [CHANGELOG](../CHANGELOG.md).

## 0.2.0 to 0.2.1

0.2.1 requires `dmstr/openapi-json-schema-bundle` ^0.7.0; ^0.6 is no longer allowed. The bundle has no migration in this release.

1. Update the dmstr bundles together: `composer update 'dmstr/*'`. 0.7 installs only next to the releases of `dmstr/api-configuration-bundle` and `dmstr/symfony-job-queue-bundle` that allow it as well.
2. Code that catches the exception of a rejected job input: where the bundle queues a job with an operation name (the scan and the import of a Firecrawl job), dmstr/symfony-job-queue-bundle now throws the `InputValidationException` of dmstr/openapi-json-schema-bundle instead of Symfony's `UnprocessableEntityHttpException`. Status code (422) and message are unchanged.

## 0.1.x to 0.2.0

0.2.0 raises the dmstr dependencies to `dmstr/api-configuration-bundle` ^0.9, `dmstr/api-platform-utils-bundle` ^0.11, `dmstr/openapi-json-schema-bundle` ^0.6 and `dmstr/symfony-job-queue-bundle` ^0.8. The bundle has no migration in this release.

1. Raise the constraint on this bundle and update the four dmstr bundles with it: `composer update 'dmstr/*'`.
2. Set `api_platform.serializer.hydra_prefix: true`, or switch the discovery filter of dmstr/api-platform-utils-bundle off with `dmstr_api_platform_utils.discovery.filter_operations_by_security: false`; without either, `/api/docs.jsonld` is answered without classes.
3. Run `bin/console cache:pool:clear cache.app` after the update, as dmstr/api-configuration-bundle 0.8.0 asks.
4. Follow the upgrade notes in the changelogs of the four dmstr bundles.
5. An application that registered `Dmstr\OpenApiJsonSchema\Service\OperationInputSchemaResolver` for the job queue may remove that registration; it does no harm.

Clients see only the operations their permissions allow in the discovery documents from now on, so they reload them after login.

See also: [configuration.md](configuration.md), [permissions.md](permissions.md)
