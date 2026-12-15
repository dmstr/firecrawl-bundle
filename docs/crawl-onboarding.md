<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Crawl onboarding tools (MCP)

[Documentation index](README.md) · [Package README](../README.md)

Four read-only tools serve a conversation in which an agent helps a person plan the crawl of a site. They are API Platform `McpTool` operations without HTTP route (`src/ApiResource/CrawlOnboarding.php`), served through [dmstr/mcp-endpoint-bundle](https://github.com/dmstr/mcp-endpoint-bundle) at `/mcp/<slug>`, and all require the permission `firecrawl:onboarding:use`.

The three Firecrawl tools contact Firecrawl through the connection named in `connection` (or the single active one) and store nothing: no job reference, no document. They return aggregates, never page HTML, so the model does not read the raw pages. Every result is plain JSON (`outputFormats` `json`), without JSON-LD keys. A Firecrawl failure is a regular result with `status: failed` (or `total: 0`) and `error`, not a tool error, because a model handles a result that names the failure more reliably; an unusable connection stays an error.

| Tool | Firecrawl | Returns |
|---|---|---|
| `crawl_sample_start` | one URL: `POST /v2/crawl` from it, `limit` 2 to 25 (default 10), `maxDiscoveryDepth` 2; several URLs (up to 5): `POST /v2/batch/scrape` of exactly these; both `formats: [rawHtml]`, `onlyMainContent: false` | `status` (`started` or `failed`), `jobId`, `kind` (`crawl` or `batch`), `error` |
| `crawl_sample_analyze` | polls the job of `jobId` and `kind`, then reads its results (following `next`) | `status`, `jobId`, `total`, `completed`, `pages` (url, statusCode, title, error), `candidates`, `alwaysExcluded`, `form`, `error` |
| `crawl_map_site` | `POST /v2/map` with `sitemap: include`, `limit` 1 to 5000 (default 2000) | `total`, `limitReached`, `hosts`, `languages`, `sections`, `sampleUrls`, `error` |
| `crawl_onboarding_reply` | none | the arguments unchanged: `step`, `message`, `form`, `plan`, `openQuestions` |

## Sample job

Repeating regions can only be found by comparing pages, so one start URL starts a small crawl from it, and several start URLs a batch scrape of exactly these pages (`Onboarding\SamplePageFetcher`). `crawl_sample_start` returns at once; `crawl_sample_analyze` waits for the job. A tool call has to end before the MCP client gives up (many MCP clients wait about 30 s; raise the `timeout` of the `mcp` connection if needed) and within the PHP request timeout (typically 60 s), so it polls for at most 20 s; a job that is not done by then answers `status: pending` with its progress, and the next call with the same `jobId` continues. Firecrawl keeps the sample job's results for 24 h by default, so a `jobId` can be resumed only within that time.

## Boilerplate analysis

`Onboarding\BoilerplateAnalyzer` looks for the page regions that should not reach the imported Markdown:

- *Category match*: a semantic tag (`nav`, `header`, `footer`, `aside`) or a class or id matching a boilerplate pattern (cookie/consent, navigation, footer, sidebar, language, contact widget, social). Only root containers count, because Firecrawl's `excludeTags` removes the whole subtree.
- *Repetition*: an element with class or id near the top of `body` whose text is identical on at least two sample pages. Main content differs between pages, so a block with the same text everywhere is boilerplate even without a telling name. Only the outermost repeated block of a branch is proposed.
- *Preselection*: a candidate on every sample page with identical text, or a strong category (cookie/consent, navigation, footer, language, social, contact widget, `nav`, `footer`) on every page. `header` and `aside` with differing text stay unticked, because both also occur inside articles. With a single sample page there is no comparison, and every category match except `header` and `aside` is preselected.

`script`, `style` and `noscript` are always removed and not offered.

## The form

`Onboarding\BoilerplateForm` builds the form on the server: `{id: "boilerplate", schema, value}`, where `schema.properties.exclude` is an array with `uniqueItems` and an `enum` of the candidate selectors (a checkbox list in a JSON Schema form editor such as Jedison, labels in `items.x-enumTitles`), plus the boolean `onlyMainContent`, and `value` carries the preselection. The agent does not copy it: it names the form as `{"id": "boilerplate"}` in its answer, and `crawl_onboarding_reply` puts in the form stored for the sample job (`Onboarding\FormStore` on the cache pool `cache.app`, 24 h, found through `plan.sampleJob.jobId`). Models asked to copy a schema tend to drop parts of it; with the stored form the choices are exactly the selectors found in the sample pages, never ones injected through page content or invented by the model. The ticked selectors become Firecrawl's `scrapeOptions.excludeTags`, which accepts tag names and CSS selectors.

## Answer tool

`crawl_onboarding_reply` is the terminal tool through which the agent gives the answer of a turn; its result is the answer, validated against the agent's `responseSchema`. With tools on offer and the answer asked for as JSON text, models sometimes end a turn after a tool result without any answer; a real tool to answer through avoids that. Its input schema is flat (`form` and `plan` plain objects), because some agent frameworks pass only the top level of a tool schema to the model; anything but a non-empty `form` object counts as "no form" (models send the string `"null"`), and empty objects stay `{}` (`preserve_empty_objects`).

## Endpoint

The application seeds a read-only endpoint of dmstr/mcp-endpoint-bundle, for example `crawl-onboarding`, whose tool allowlist holds the four tools, with a required permission of the application's choice (it must be registered). The agent reaches that endpoint through an MCP connection that forwards the user's token (`forward_jwt` in dmstr/api-configuration-bundle), so the tools act as the person chatting, who needs the endpoint's permission and `firecrawl:onboarding:use`. The tools need an active `firecrawl` connection.

## Example agent

The agent's instructions and `responseSchema` belong to the application. A proven shape: the agent proposes, a human decides. It only reads, and its result is a crawl plan in its structured answer; it never stores, starts or schedules a crawl. It is started with one to five sample pages of a site (pages of different types, such as the home page, a list page and a detail page, give the comparison the most to work with) and answers every turn through `crawl_onboarding_reply`, with a form per step:

| Step | Tool | Form offered | Decided into `plan` |
|---|---|---|---|
| `boilerplate` | `crawl_sample_start` with all sample pages, then `crawl_sample_analyze` until the job is done | `boilerplate` (stored form): checkbox list of the regions found, preselected; `onlyMainContent` | `startUrls`, `sampleJob` |
| `discovery` | `crawl_map_site` on the start of the site | `scope`: languages (when the site has several), page `limit` | `scrapeOptions` (`onlyMainContent`, `excludeTags`) |
| `topics` | none | `topics`: path prefixes as topics, noise prefixes to exclude | `languages`, `limit` |
| `review` | none | none | `topics`, `includePaths`, `excludePaths`; `openQuestions` names what is left (import target, schedule, credential) |

The answer object has the keys `step`, `message` (what was found and what the user is asked to decide), `form` (`{id, schema, value}` or null; the forms of the later steps are built by the model from the `crawl_map_site` result), `plan` (`startUrls`, `sampleJob` with `jobId` and `kind`, `scrapeOptions`, `languages`, `limit`, `topics` with `name` and `pathPrefix`, `includePaths`, `excludePaths` as Firecrawl regular expressions) and `openQuestions` (at most five). A client renders `form.schema` with `form.value` as an editable form and sends the submitted value as the next user message, `{"form": "<id>", "value": {…}}`; a plain-text answer works as well. The plan maps onto a [crawl profile](crawl-profiles.md) (`discover`, `crawl` and `import` sections), which the user creates under `/api/admin/crawl_profiles`.

See also: [crawl-profiles.md](crawl-profiles.md), [permissions.md](permissions.md), [connections.md](connections.md)
