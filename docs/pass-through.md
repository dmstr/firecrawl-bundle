<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Pass-through resources

[Documentation index](README.md) · [Package README](../README.md)

Four synchronous operations forward a request body unchanged to a Firecrawl instance and return the decoded answer verbatim (HTTP 200, `application/json`). Nothing is stored. They require the permission `firecrawl:passthru:execute` and appear under the OpenAPI tag `Firecrawl`.

| Operation | Route | Firecrawl | Console twin |
|---|---|---|---|
| `firecrawl_scrape` | `POST /api/firecrawl/scrape` | `POST /v2/scrape` | `firecrawl:scrape <url>` |
| `firecrawl_map` | `POST /api/firecrawl/map` | `POST /v2/map` | `firecrawl:map <url>` |
| `firecrawl_crawl` | `POST /api/firecrawl/crawl` | `POST /v2/crawl` | `firecrawl:crawl <url>` |
| `firecrawl_batch_scrape` | `POST /api/firecrawl/batch_scrape` | `POST /v2/batch/scrape` | `firecrawl:batch-scrape <urls>...` |

```bash
curl -X POST -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  -d '{"url": "https://www.example.org/", "formats": ["markdown"], "apiConfiguration": "default"}' \
  https://app.example.org/api/firecrawl/scrape
```

## Request

The body is validated against the operation's input schema, `config/schemas/<operation-with-dashes>-input.json` (e.g. `firecrawl-batch-scrape-input.json`; draft-07, also the OpenAPI `requestBody`): `url` (or the non-empty list `urls` for batch scrape) must be an absolute http(s) URL. The common Firecrawl options are documented there, and any other option is forwarded unchanged (`additionalProperties: true`). Malformed JSON is answered with 400, a schema violation with 422.

The connection is chosen with `apiConfiguration` (IRI, full or partial UUID, or name of an active `firecrawl` connection), given in the body or as query parameter; the query parameter wins. Without it the single active `firecrawl` connection is used, and 422 is returned when there is none or several. `apiConfiguration` is consumed by the bundle and never forwarded.

## Response

The operations accept `Accept: application/json` and `application/ld+json` and answer `application/json` either way; errors are problem documents (`application/problem+json`) under `application/json` and Hydra errors under `application/ld+json`.

Requests are synchronous and limited by the connection `timeout` (at most 55 s), because they are served within the PHP request timeout (typically 60 s). Long jobs run on the instance: crawl and batch scrape only start them and return their `id` and status `url`; the pass-through resources neither store nor track them. To track a crawl, start it through the [job reference table](jobs.md).

A Firecrawl failure is answered with 502 and an `application/problem+json` document whose `detail` carries the remote status and a body excerpt, e.g. `Firecrawl scrape failed: HTTP 500: <body excerpt>`. The processor builds this document itself, because API Platform replaces the detail of every 5xx with "Internal Server Error" outside debug mode.

All four operations carry the custom action marker `extraProperties: ['custom_action' => true]`, see [architecture.md](architecture.md#custom-action-marker).

## Console twins

```bash
bin/console firecrawl:scrape https://www.example.org/ --connection=default --body='{"formats": ["markdown"]}'
bin/console firecrawl:batch-scrape https://www.example.org/a https://www.example.org/b
```

The twins use the same `Passthru\PassthruService`, so validation, connection choice and logging are identical: `--connection` (`-c`) selects the connection, `--body` (`-b`) adds options (the url argument wins over `url` in it, the urls arguments over `urls`), the answer is printed as pretty JSON, and errors exit with 1. Every call writes one info line to the `firecrawl` log channel with operation, connection, target URL(s), acting user (`cli` on the console) and outcome.

See also: [jobs.md](jobs.md), [client.md](client.md), [permissions.md](permissions.md)
