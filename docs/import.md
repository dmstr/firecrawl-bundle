<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Import

[Documentation index](README.md) · [Package README](../README.md)

The bundle reads, paginates and normalises crawl results; the application decides how a page is stored. Both imports use the same port: the import of a completed job (below) and the Import action of a [crawl profile](crawl-profiles.md#import).

## The port

The application implements `Dmstr\Firecrawl\Import\PageImporterInterface` and aliases it in its own `config/services.yaml`; the bundle neither ships nor instantiates an implementation, and the container does not compile without the alias:

```yaml
services:
    Dmstr\Firecrawl\Import\PageImporterInterface: '@App\Import\FirecrawlPageImporter'
```

| Method | Called | Contract |
|---|---|---|
| `prepare(string $collectionReference, ?string $site): ImportTarget` | before a job exists (API processor, CLI) and again when it starts | resolve the target (UUID, IRI or name) and apply the application's rules; throw `UnprocessableEntityHttpException` to reject it |
| `import(ImportTarget $target, CrawledPage $page, callable $progress): PageOutcome` | once per page | store the page to completion; `$progress(int $done, int $total)` reports progress within the page; return a failed outcome for page-level problems and throw only when the job cannot continue |
| `deleteVanished(ImportTarget $target, array $seenUrls): int` | after a complete import with `deleteVanished` | remove the documents of `$target->site` imported from Firecrawl whose URL is not in `$seenUrls`; return the number removed |

The value objects carry strings only, so the bundle never sees the application's entities:

- `ImportTarget`: `collectionId`, `collectionName`, `site` (lower-cased host of the start URL, null for a batch scrape), `chunkOptions` (`chunkTargetSize`, `chunkOverlap`, `chunkMinSize` from a crawl profile; empty means the application's defaults);
- `CrawledPage`: normalised `url` (the match key), `markdown` after the setext rewrite below, `title`, `statusCode`;
- `PageOutcome`: `created`, `replaced`, `skipped` or `failed` with `reason`, each with the `documentId` when known.

`collection` is the name the bundle uses for the import target; what it is (a folder, a knowledge base, a tag) is the application's business.

The expected matching: the implementation looks a page up by its normalised URL among the documents it imported from Firecrawl, never among uploaded documents. Not found is `created`; found with the same content (for example the same sha256 of the Markdown) and fully processed (for example embedded) is `skipped`; found with different content, or with the same content but not fully processed because an earlier attempt failed, is `replaced` in place, keeping the document's id. Pages that did not change on the site may still differ byte for byte between two crawls (timestamps, dynamic content); they then count as `replaced`, never as lost.

## Importing a job

`POST /api/refs/firecrawl_jobs/{id}/import` (operation `firecrawl_job_import`, permission `firecrawl:job:write`) imports the result of a `completed` crawl or batch scrape, one document per page, and answers 201 with a `Job` of type `firecrawl_job_import` that runs in the Messenger worker. The body (`src/Entity/Refs/FirecrawlJob/import.input.json`, draft-07, no other properties) takes:

- `collection` (required): IRI, UUID or name of the target, passed to `prepare()`;
- `deleteVanished` (boolean, default `false`): remove the documents of pages that are no longer in the crawl (crawls only).

```json
{"collection": "/api/collections/0199a5b2-…", "deleteVanished": true}
```

Before a job is created, the request is checked: 404 for an unknown job reference, 400 for malformed JSON, 422 for a schema violation, a job that is not of type `crawl` or `batch_scrape`, a job that is not `completed` (run `sync` first), `deleteVanished` on a batch scrape, or a target that `prepare()` rejects. Nothing is stored when a check fails.

`Import\JobImporter` orchestrates one import (shared by the job processor and the CLI), `Import\ResultReader` reads the result, `Import\SetextHeadingNormalizer` and `Import\UrlNormalizer` normalise the pages.

### Reading the result

The reader fetches the status page (`GET /v2/crawl/{id}` or `GET /v2/batch/scrape/{id}`) and then follows the top-level `next` link one result page at a time, so memory does not grow with the page count. The `next` link must point to this job's own result endpoint (the path above with the job's remote id, any query); anything else fails the import. Its scheme and host are not checked, because the client always replaces them with the connection's base URL (Firecrawl emits `next` with `http://`). A `next` inside page content is never followed.

Every result entry with Markdown and a usable source URL becomes a page; an entry without them counts as failed. The page URL is `metadata.sourceURL` (or `metadata.url`), normalised: fragment removed, scheme and host lower-cased, trailing slash dropped except for the root path, `www.` and the query kept. A normalised URL longer than 2048 characters counts as failed.

### Setext headings

Firecrawl often renders headings as setext (`Title` underlined with `===` or `---`), which Markdown splitters that cut at headings do not recognise. Before a page is handed to the port, a setext underline directly below a single paragraph line is rewritten to an ATX heading (`# Title`, `## Title`). Horizontal rules (`---` after a blank line or at the top), tables, list items, blockquotes, indented and fenced code and a YAML front matter block stay unchanged; an underline below a paragraph of several lines is left alone on purpose. The rewrite is idempotent.

### Report

The job's `resultData`, also printed by the CLI:

```json
{
  "created": 12, "replaced": 3, "skipped": 40, "deleted": 2, "failed": 1, "pages": 56,
  "site": "www.example.org",
  "failures": [{"url": "https://www.example.org/a", "reason": "…", "document": "…"}],
  "deletion": "skipped",
  "deletionSkippedReason": "1 page(s) failed; nothing is removed after an incomplete import."
}
```

`pages` counts the result entries read, `site` is the lower-cased host of the crawl's start URL (`null` for a batch scrape), `failures[].document` is present when a document is involved, and `deletion` is `off` (not requested), `done` (with the count in `deleted`) or `skipped` (with `deletionSkippedReason`). The job reports its progress in percent, per page and within a page. It fails when every page failed or the result holds no pages; a partial report is kept in `resultData` of a failed job as well.

### Removing vanished pages

With `deleteVanished`, `deleteVanished()` removes the documents of the same site (the host of the crawl's start URL) whose URL is not in this crawl. It runs only when the job is a crawl, every result page was read and no page failed; otherwise the report says `deletion: skipped` and why. Batch scrapes do not support it (an arbitrary URL list says nothing about missing pages), and their documents belong to no site, so a later crawl never removes them.

### Result lifetime

Firecrawl keeps results only for a while: upstream, completed scrape jobs (including batch scrape pages) are removed after 1 hour and crawl groups after their TTL, 24 hours by default; a self-hosted instance may differ. Import shortly after `sync` reports `completed`. Firecrawl does not document how an expired result looks, so the import detects it heuristically: HTTP 404, a 2xx answer with `success: false`, or an `expiresAt` in the past. An expired or unknown result, a remote status other than `completed` and a foreign continuation link fail the job with a readable message and without a retry, also when the result expires between two result pages (pages read before stay imported, nothing is removed). Transport failures are retried by Messenger; a re-run skips the pages already imported.

### Console twin

```bash
bin/console firecrawl:jobs:import <id> <collection> [--delete-vanished]
```

Runs the same checks and the same import synchronously, without a queue job; `<id>` is a full or partial UUID of the job reference, `<collection>` an IRI, UUID or name. Prints the report as JSON and exits non-zero when a check or the import fails (the partial report is printed as well). Every import writes one info line to the `firecrawl` log channel and one warning per failed page.

See also: [jobs.md](jobs.md), [crawl-profiles.md](crawl-profiles.md), [permissions.md](permissions.md)
