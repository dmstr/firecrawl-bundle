<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Job reference table

[Documentation index](README.md) · [Package README](../README.md)

`Dmstr\Firecrawl\Entity\Refs\FirecrawlJob` (table `ref_firecrawl_job`, see [migrations.md](migrations.md)) mirrors jobs on Firecrawl instances. Every row belongs to the `firecrawl` connection it runs on (`apiConfiguration`, foreign key with `ON DELETE CASCADE`); a remote id is unique per connection (partial unique index on `(api_configuration_id, firecrawl_id) WHERE firecrawl_id IS NOT NULL`, because scrape rows have no remote id). Rows are only created and changed through the actions below; there is no generic write operation.

| Operation | Route | Permission | Result |
|---|---|---|---|
| `firecrawl_job_start` | `POST /api/refs/firecrawl_jobs` | `firecrawl:job:write` | 201; scrape → `completed` with `resultSummary` (`metadata`, `markdown_length`), crawl and batch scrape → `scraping` with `firecrawlId`, remote error → `failed` with `errorMessage` |
| `firecrawl_job_sync` | `POST /api/refs/firecrawl_jobs/{id}/sync` | `firecrawl:job:write` | 200; status and `resultSummary` (`total`, `completed`, `credits_used`) from `GET /v2/crawl/{id}` (batch scrape: `GET /v2/batch/scrape/{id}`); a remote error keeps the status and sets `errorMessage`, a row without remote id is returned unchanged |
| `firecrawl_job_scan` | `POST /api/refs/firecrawl_jobs/scan` | `firecrawl:job:write` | 201 `Job` of type `firecrawl_job_scan` |
| `firecrawl_job_import` | `POST /api/refs/firecrawl_jobs/{id}/import` | `firecrawl:job:write` | 201 `Job` of type `firecrawl_job_import`, see [import.md](import.md) |
| `GET` item and collection | `/api/refs/firecrawl_jobs` | `firecrawl:job:read` | 30 per page; filters `status`, `type`, `url` (partial), `apiConfiguration` |

`Job` is the entity of [dmstr/symfony-job-queue-bundle](https://github.com/dmstr/symfony-job-queue-bundle); a Messenger worker runs it. Sync, scan and import carry the custom action marker; the start is an ordinary create operation.

## Start

The start body (`src/Entity/Refs/FirecrawlJob/start.input.json`) takes:

- `type`: `scrape`, `crawl` or `batch_scrape`, default `crawl`;
- `url`: http(s), required for scrape and crawl;
- `urls`: non-empty list of http(s) URLs, required for `batch_scrape`; the row's `url` is the first entry, the full list is stored in `options.urls` and sent as `['urls' => …] + options` to `POST /v2/batch/scrape`;
- `options`: Firecrawl request options such as `formats`, `limit`, `scrapeOptions`; the URL argument wins over `options.url`;
- `apiConfiguration`: optional connection reference, default the single active connection.

Malformed JSON is answered with 400, schema violations and unusable connections with 422.

## Scan

The scan body (`scan.input.json`) takes only the optional `apiConfiguration`. The scan creates a row (`type = crawl`, `status = scraping`) for every active crawl (`GET /v2/crawl/active`) of all `firecrawl` connections, or of the one in the body, that is not mirrored yet. Inactive connections are skipped and existing rows are never changed; `sync` refreshes them. It covers crawls only, because Firecrawl lists only active crawls; batch scrapes are tracked from their start row.

The job result is the summary `created`, `unchanged`, `scanned`, `skipped`, `failed`, `connections[]`. The job fails when every scanned connection failed or when the referenced connection no longer exists.

## Console twins

```bash
bin/console firecrawl:jobs [--status=STATUS] [--type=TYPE] [--connection=REF] [--limit=50]
bin/console firecrawl:jobs:start <type> <url>... [--connection=REF] [--options=JSON]
bin/console firecrawl:jobs:sync <id>
bin/console firecrawl:jobs:scan [--connection=REF]
bin/console firecrawl:jobs:import <id> <collection> [--delete-vanished]
```

`firecrawl:jobs:start` takes one URL for scrape and crawl and one or more for `batch_scrape`. `<id>` is a full or partial UUID. Scan and import run synchronously, without a queue job. Start, sync, scan and import exit non-zero on failure.

See also: [import.md](import.md), [pass-through.md](pass-through.md), [console-commands.md](console-commands.md)
