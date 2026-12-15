<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Connections

[Documentation index](README.md) · [Package README](../README.md)

A connection is an `ApiConfiguration` row of [dmstr/api-configuration-bundle](https://github.com/dmstr/api-configuration-bundle), managed under `/api/admin/api_configurations` like every other connection type. The bundle adds two types; their schema branches of `configJson` and their health clients are contributed by `FirecrawlExtension` and `FileConverterExtension`. Create them through the API or with the seed commands in [console-commands.md](console-commands.md#seed-commands).

## `firecrawl`

One Firecrawl instance. The schema branch is [`schema.json`](../schema.json) (draft-07):

| Field | Type | Required | Meaning |
|---|---|---|---|
| `firecrawl` | `true` | yes | discriminator flag (read-only) |
| `type` | `"firecrawl"` | yes | connection type (read-only) |
| `endpoint_type` | `"rest"` | yes | endpoint type (read-only) |
| `base_url` | URI, `^https?://` | yes | base URL of the instance; the client appends `/v2/...` |
| `api_key` | string, min. 1 | no | `writeOnly`: encrypted at rest and masked as `********` in responses (reading connections needs the permission `apiconfig:read` of dmstr/api-configuration-bundle); the client sends `Authorization: Bearer` only when it is set |
| `timeout` | integer 1 to 55 | no | HTTP timeout and maximum duration per request, default 30 |
| `verify_ssl` | boolean | no | verify the TLS certificate and host name, default `true` |

No other properties are allowed. Example:

```json
{
  "name": "default",
  "active": true,
  "configJson": {
    "firecrawl": true,
    "type": "firecrawl",
    "endpoint_type": "rest",
    "base_url": "https://firecrawl.example.org",
    "api_key": "fc-...",
    "timeout": 30
  }
}
```

The timeout is capped at 55 seconds because synchronous scrape and map requests are served within the PHP request timeout of the web server, typically 60 seconds (for example php-fpm's `request_terminate_timeout`): a longer client timeout would let the server kill the worker before the client can report the timeout as an error.

Names of `firecrawl` connections are unique among `firecrawl` connections (`FirecrawlConnectionNameUnique`, violation on `name`); other connection types may reuse a name. Wherever the bundle takes a connection reference (`apiConfiguration`, `--connection`, `connection`), it accepts an IRI, a full or partial UUID or a name of an active `firecrawl` connection. Where an operation needs exactly one connection (pass-through, starting a job, `firecrawl:crawl-profile:import`, the onboarding tools), it uses the single active connection without a reference and fails with 422 when there is none or several. Where the reference is a filter (`firecrawl:jobs`, `firecrawl:jobs:scan` and the scan body), leaving it out means all connections.

### Health probe

`GET /api/admin/api_configurations/{id}/health` and `app:api-configuration:health <id>` of dmstr/api-configuration-bundle call `GET /v2/crawl/active` through `FirecrawlHealthClient`:

- success: `status: ok`, `authenticated: true`, message `Firecrawl reachable, N active crawl(s).`, `metadata.custom.activeCrawls` (int);
- failure: `status: error`, `authenticated: false`, a message with the cause and `error.code`:
  - `UNAUTHENTICATED`: HTTP 401 or 403, whatever the body format (Firecrawl answers a wrong key with a plain-text `Forbidden`);
  - `PROTOCOL`: the instance answered with 2xx, but not with a JSON object or without a `crawls` list;
  - `UNREACHABLE`: everything else, including network, TLS and timeout failures, HTTP 5xx and an unusable configuration.

`FirecrawlHealthClient::classify(\Throwable)` exposes the mapping. Creating the health client performs no I/O.

## `file-converter`

The service that turns document files (PDF, Office formats, CSV) into Markdown for [crawl profiles](crawl-profiles.md#document-files). The bundle sends it the file bytes only, never a URL, cookie or secret. The schema branch is `src/Connection/file-converter.schema.json`:

| Field | Type | Required | Meaning |
|---|---|---|---|
| `file-converter` | `true` | yes | discriminator flag (read-only) |
| `type` | `"file-converter"` | yes | connection type (read-only) |
| `endpoint_type` | `"rest"` | yes | endpoint type (read-only) |
| `base_url` | URI, `^https?://` | yes | base URL of the service, e.g. `http://converter:8000`; the bundle appends `/convert` and `/health` |
| `timeout` | integer 1 to 3600 | no | HTTP timeout per file, default 300 |

A profile names no converter: the crawl uses the only active `file-converter` connection and fails with a message when there is none or more than one.

The bundle calls `POST <base_url>/convert` with a multipart body: the part `file` and the fields `ext`, `converter` (`markitdown`, `pandas`, `xlsx-formulas`, or empty for the service's choice), `page_markers` and `ocr` (`true` or `false`). The service answers 200 with a JSON object holding `markdown` and optionally `title`, `converter`, `pages` and `route`; any other status fails the file with the answer's `detail`.

### Health probe

`GET <base_url>/health` with a 10 second timeout must answer 200 with `{"status": "ok"}`. Success is `status: ok` with the message `Converter reachable.`; every failure is `status: error` with `error.code` `UNREACHABLE`.

See also: [console-commands.md](console-commands.md), [client.md](client.md), [crawl-profiles.md](crawl-profiles.md)
