<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Console commands

[Documentation index](README.md) · [Package README](../README.md)

The bundle ships 15 commands. Their names are public API, the `app:crawl:` prefix included. A connection option (`--connection`, `-c`) takes an IRI, a full or partial UUID or a name of an active `firecrawl` connection. On the commands that need exactly one connection (the pass-through twins, `firecrawl:jobs:start`, `firecrawl:crawl-profile:import`) it defaults to the single active one; on `firecrawl:jobs` and `firecrawl:jobs:scan` it is only a filter, and leaving it out means all connections. The commands check no permissions.

| Command | Purpose | Details |
|---|---|---|
| `firecrawl:connection:seed` | create or update `firecrawl` connections | below |
| `firecrawl:file-converter:seed` | create or update a `file-converter` connection | below |
| `firecrawl:scrape`, `firecrawl:map`, `firecrawl:crawl`, `firecrawl:batch-scrape` | pass-through twins | [pass-through.md](pass-through.md#console-twins) |
| `firecrawl:jobs`, `firecrawl:jobs:start`, `firecrawl:jobs:sync`, `firecrawl:jobs:scan` | job reference table | [jobs.md](jobs.md#console-twins) |
| `firecrawl:jobs:import` | import a completed job | [import.md](import.md#console-twin) |
| `app:crawl:discover`, `app:crawl:run`, `app:crawl:import` | the three steps of a crawl profile | [crawl-profiles.md](crawl-profiles.md#running-a-profile) |
| `firecrawl:crawl-profile:import` | create or update a crawl profile from a YAML file | [crawl-profiles.md](crawl-profiles.md#importing-a-yaml-profile) |

The health probe of a connection is the command `app:api-configuration:health <id>` of dmstr/api-configuration-bundle, see [connections.md](connections.md).

## Seed commands

### `firecrawl:connection:seed`

```bash
bin/console firecrawl:connection:seed [<name>] [--url=URL] [--api-key=KEY] [--timeout=SECONDS] [--no-verify-ssl]
bin/console firecrawl:connection:seed --file=FILE
```

Creates the `firecrawl` connection `<name>` (default `default`) and/or the connections of a seed file, or brings them in line with the given values. `--url` and `--api-key` default to `dmstr_firecrawl.seed.base_url` and `dmstr_firecrawl.seed.api_key` ([configuration.md](configuration.md#bundle-tree)); an explicitly empty `--api-key=` stores no key. `--timeout` takes 1 to 55 seconds. The seed file is a JSON list of connections; `config` takes `base_url` (required), `api_key`, `timeout` and `verify_ssl` with the meaning of the [schema](connections.md#firecrawl), and unknown keys are an error:

```json
[
  {
    "name": "default",
    "config": {
      "base_url": "https://firecrawl.example.org",
      "api_key": "REPLACE-WITH-YOUR-FIRECRAWL-API-KEY"
    }
  }
]
```

The single connection is seeded first, then the file in order. The command

- prints a note and exits with 0 without touching the database when the URL is empty (after trimming) and there is no `--file`; with `--file`, the single connection is skipped silently;
- creates a missing connection (active);
- updates an existing connection with a different `configJson` in place and keeps its active flag;
- leaves an existing connection with an equal `configJson` alone (no flush, `updatedAt` unchanged);
- validates before writing, so the schema and the name uniqueness apply as through the API, and drops a rejected update from the managed entity;
- seeds the remaining entries when one fails and then exits with 1;
- never prints an API key and never contacts the instance.

The seed replaces the whole `configJson`, so it suits environments that take the connection from their configuration. Where connections are maintained through the API, leave the seed values empty and do not run the command routinely: a run without `--api-key` would remove a key set through the API.

### `firecrawl:file-converter:seed`

```bash
bin/console firecrawl:file-converter:seed <name> --url=URL
```

Creates the `file-converter` connection `<name>` (active) or updates its `base_url`, keyed by the name among `file-converter` connections; an equal connection is left alone. The connection is validated like through the API, so a missing or non-http(s) `--url` exits with 1. The service is not contacted. The seed writes no `timeout`, so the default of 300 seconds applies.

## Exit codes

All commands exit with 0 on success and 1 on failure; `firecrawl:jobs` and `firecrawl:jobs:start` exit with 2 for invalid arguments or options. `app:crawl:import` and `firecrawl:jobs:import` also exit with 1 when every page failed, after printing the report; a partial failure prints a warning and exits with 0.

See also: [crawl-profiles.md](crawl-profiles.md), [jobs.md](jobs.md), [pass-through.md](pass-through.md)
