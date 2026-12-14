<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Migrations

[Documentation index](README.md) · [Package README](../README.md)

The bundle registers its migrations path `migrations/` under the namespace `Dmstr\Firecrawl\Migrations`. Run them with the application's migrations:

```bash
php bin/console doctrine:migrations:migrate
```

The migrations are written for PostgreSQL: they create `UUID`, `JSON` and `TIMESTAMP WITH TIME ZONE` columns and use a PL/pgSQL block.

| Migration | Change |
| --- | --- |
| `Dmstr\Firecrawl\Migrations\Version20261003000000` | baseline: creates the table `ref_firecrawl_job` with the index `idx_firecrawl_job_status`, unless the table already exists |
| `Dmstr\Firecrawl\Migrations\Version20261003001023` | links `ref_firecrawl_job` to its `firecrawl` connection: column `api_configuration_id` (foreign key with `ON DELETE CASCADE` onto `dmstr_api_configuration`), partial unique index on the remote id; existing rows are deleted |
| `Dmstr\Firecrawl\Migrations\Version20261105130000` | creates the table `firecrawl_crawl_profile` |
| `Dmstr\Firecrawl\Migrations\Version20261106120000` | renames the converter connection link of a crawl profile and migrates `converter` connections to the type `file-converter` |
| `Dmstr\Firecrawl\Migrations\Version20261106140000` | adds the `import` section to `firecrawl_crawl_profile` |
| `Dmstr\Firecrawl\Migrations\Version20261106150000` | drops the file converter link of a crawl profile (the only active `file-converter` connection is used) |

Existing databases store these class names in their migrations table, so they never change.

## Ordering

Doctrine's default comparator orders migrations by their fully qualified class name, so no custom comparator is needed: the bundle's migrations run in the order of the table above, and the only foreign table they reference, `dmstr_api_configuration`, is created by dmstr/api-configuration-bundle, whose namespace `Dmstr\ApiConfiguration\Migrations` sorts before `Dmstr\Firecrawl\Migrations`. An application that orders the migrations of all namespaces by their version timestamp gets the same order, because the baseline is older than every other migration of the bundle.

## Installations older than the baseline

Before the baseline existed, `ref_firecrawl_job` could be created by a migration of the application, with `Version20261003001023` and later already recorded as executed. On such a database only the baseline is new: it finds the table, changes neither its structure nor its rows, and Doctrine records it as executed. The baseline is not skipped, because a skipped migration is not recorded and would stay pending. The application's own migration can stay as it is; it must not drop the table.

See also: [jobs.md](jobs.md), [crawl-profiles.md](crawl-profiles.md), [upgrading.md](upgrading.md)
