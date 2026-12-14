<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Crawl profiles

[Documentation index](README.md) · [Package README](../README.md)

A crawl profile describes one website: where to start, which links to skip, which page elements to cut out, how to log in and whether document files are converted. It runs in three steps, each writing to `var/crawl/<profile>/` below the project directory:

1. **Discover** walks the links and writes the URL list `urls.json`.
2. **Crawl** scrapes the listed pages and converts the listed files to Markdown files in `documents/`.
3. **Import** hands the Markdown files to the application's [import port](import.md).

The profile runs on its own `firecrawl` connection; document files go through the only active [`file-converter` connection](connections.md#file-converter).

## Resource

`Dmstr\Firecrawl\Entity\CrawlProfile`, table `firecrawl_crawl_profile`, under `/api/admin/crawl_profiles` with the OpenAPI tag `Firecrawl`. Every operation requires `firecrawl:profile:manage`.

| Operation | Route |
|---|---|
| collection, 30 per page, ordered by name | `GET /admin/crawl_profiles` |
| item | `GET /admin/crawl_profiles/{id}` |
| create (201), update, delete | `POST /admin/crawl_profiles`, `PATCH`, `DELETE /admin/crawl_profiles/{id}` |
| actions, 201 with a `Job` | `POST /admin/crawl_profiles/{id}/discover`, `/crawl`, `/import` |

Filters: `name` (partial), `firecrawlConnection` (exact), `active` (boolean).

| Field | Meaning |
|---|---|
| `name` | lowercase letters, digits and dashes, at most 100 characters, unique; the argument of the crawl commands |
| `active` | an inactive profile is not crawled; default `true` |
| `firecrawlConnection` | IRI of a `firecrawl` connection (required; another type is a violation) |
| `discover` | the link walk, see below (required) |
| `crawl` | excluded page elements and file conversion, see below |
| `auth` | form login of the site, or `null` to crawl anonymously |
| `import` | target of the Import action, or `null` until it is set up |
| `createdAt`, `updatedAt` | read-only |

Each section is validated against its JSON Schema in `src/Entity/CrawlProfile/` (`discover.json`, `crawl.json`, `auth.json`, `import.json`), which dmstr/openapi-json-schema-bundle also publishes for form editors. Lists the editor shows as one line are comma separated text.

### `discover`

| Key | Type | Default | Meaning |
|---|---|---|---|
| `seeds` | list of http(s) URLs, at least one | | start URLs; one breadth-first walk per seed |
| `allowedDomains` | comma separated text | every linked host | hosts in scope, subdomains included; required with a login |
| `excludedDomains` | comma separated text | | hosts never followed |
| `excludedUrlPatterns` | list of strings | | substring, or a glob against the whole URL when it contains `*` or `?`; must contain the logout URL of a logged-in crawl |
| `maxDepth` | integer 0 to 50 | 3 | link depth from the seed |
| `limit` | integer 1 to 100000 | 100 | safety cap of pages per seed |
| `fileExtensions` | subset of `pdf`, `doc`, `docx`, `xls`, `xlsx`, `ppt`, `pptx`, `rtf`, `odt`, `ods`, `csv` | | links with these extensions are listed as files, not scraped as pages |
| `downloadHints` | comma separated text | | path substrings that mark a link without extension as a download |
| `fileDomains` | comma separated text | | further hosts that may serve the files, e.g. a CDN; the session cookie is never sent to them |

### `crawl`

| Key | Type | Default | Meaning |
|---|---|---|---|
| `excludedTags` | comma separated tag names | | removed from every page, e.g. `nav, form, footer, aside` |
| `excludedSelector` | comma separated CSS selectors | | removed from every page, e.g. `.cookie-banner` |
| `waitFor` | integer 0 to 60000 | | milliseconds Firecrawl waits after the page loaded, for content loaded by scripts |
| `convertFiles` | boolean | `false` | download the files of the URL list and convert them |
| `maxFileBytes` | integer | 20971520 | size limit per file |
| `pdfPageMarkers` | boolean | `true` | a `<!--page:N-->` line before each PDF page |
| `ocr` | boolean | `false` | read PDF pages without a text layer by OCR (slow) |
| `converters` | list of `{extension, converter}` | service default | conversion tool per extension: `markitdown`, `pandas` or `xlsx-formulas` |

`excludedTags` and `excludedSelector` together become Firecrawl's `scrapeOptions.excludeTags`.

### `auth`

| Key | Type | Default | Meaning |
|---|---|---|---|
| `type` | `yii2-form` or `keycloak` | `yii2-form` | the login flow, see [Login](#login) |
| `loginUrl` | http(s) URL | | required |
| `usernameField` | name or CSS selector | `LoginForm[login]` | ignored for `keycloak` |
| `passwordField` | name or CSS selector | `LoginForm[password]` | ignored for `keycloak` |
| `username` | string | | required |
| `password` | string, write-only | | stored encrypted in its own column and read as `********` |
| `passwordSet` | boolean, read-only | | whether a password is stored |
| `removePassword` | boolean | `false` | deletes the stored password on save |

Sending the mask `********`, an empty string or no `password` keeps the stored password; `null` or `removePassword: true` deletes it, and so does `auth: null`. The password is encrypted with the key of dmstr/api-platform-utils-bundle, see [configuration.md](configuration.md).

### `import`

| Key | Type | Default | Meaning |
|---|---|---|---|
| `collection` | string, required | | the import target (IRI), passed to the port's `prepare()` |
| `chunkTargetSize` | integer, required | 1500 | passed to the port in `ImportTarget::$chunkOptions` |
| `chunkOverlap` | integer, required | 200 | as above |
| `chunkMinSize` | integer, required | 300 | as above |
| `deleteVanished` | boolean | `true` | remove the documents of pages the latest crawl no longer has |

## Running a profile

| Step | Action | Command | Reads | Writes |
|---|---|---|---|---|
| Discover | `POST …/{id}/discover` | `app:crawl:discover <profile> [--limit=N] [--no-login]` | the profile | `urls.json` |
| Crawl | `POST …/{id}/crawl` | `app:crawl:run <profile> [--limit=N] [--only=TEXT] [--raw] [--no-files] [--no-login]` | `urls.json` | `documents/` with `documents.json` |
| Import | `POST …/{id}/import` | `app:crawl:import <profile>` | `documents/documents.json` | through the import port |

An action queues a background job of dmstr/symfony-job-queue-bundle (types `crawl_profile_discover`, `crawl_profile_crawl`, `crawl_profile_import`, input `{"crawlProfile": "<uuid>"}`), which `CrawlCommandJobProcessor` runs with the same command as on the shell. The last 200 lines of the command output become the job's `resultData.output`. A profile runs one job at a time, because each step reads what the one before wrote: the same step while it is pending or running returns that job, another step is refused with 409. A failed command fails the job without a Messenger retry; start it again after the fix. The commands load only active profiles.

### Discover

`app:crawl:discover` walks the links itself, breadth first from each seed, with one Firecrawl scrape per page (format `links`). It does not use Firecrawl's crawl endpoint, because that obeys `robots.txt` and cannot be told otherwise, while a single scrape does not check it. Redirects are resolved first, because Firecrawl drops the cookie when it follows one. `--limit` overrides `discover.limit`.

`urls.json` holds `seeds`, `pages`, `files` and `broken` (broken links with the page that links to them). Only the latest result exists; the next discover replaces it.

The URL list is readable through the API as `CrawlUrlList`, read from the file and not stored:

| Route | Content |
|---|---|
| `GET /admin/crawl_url_lists` | one entry per profile with a list: `profile`, `discoveredAt`, `pages`, `files`, `broken` (counts) |
| `GET /admin/crawl_url_lists/{profile}` | the same, plus `urls`, the whole file |

### Crawl

`app:crawl:run` scrapes the pages of `urls.json` one by one to Markdown, with the profile's excluded elements, and writes one file per page to `documents/` with the index `documents.json` (file, URL, title, status). A page or file whose Markdown equals that of an earlier URL is counted as a duplicate and not written again.

- `--limit=N` scrapes only the first N pages, `--only=TEXT` only the pages whose URL contains the text.
- `--raw` excludes nothing and writes to `documents-raw/`, to compare before and after.
- `--no-files` skips the file conversion, `--no-login` the login.

Review the Markdown before the import; the import is a separate step on purpose.

### Document files

With `crawl.convertFiles`, the files of `urls.json` are downloaded and sent to the `file-converter` connection. The download sends the session cookie only to the host of the file URL when it is a site host, never across a redirect to another host and never to `fileDomains`; it stops at `maxFileBytes`. A download URL without an extension gets its type from the `Content-Type` or `Content-Disposition` of the answer. A file that fails, or whose Markdown has no text (a scan without OCR), is skipped with a warning.

### Import

`app:crawl:import` hands every file of `documents.json` to the [import port](import.md) and needs the profile's `import` section. The documents are attributed to the host of the profile's first seed. With `deleteVanished` (the default) the documents of that site whose URL the crawl no longer has are removed afterwards, but only when every page was imported. The report has `created`, `replaced`, `skipped`, `failed`, `deleted`, `pages`, `site`, `collection`, `failures` and `deletion`, as in [import.md](import.md#report).

## Login

With an `auth` section, discover and crawl log in first and send only the session cookie to Firecrawl, in the scrape's `headers`; Firecrawl never sees the password, and the cookie is not stored.

- `yii2-form`: a GET of the login form, then a POST with the credentials and the hidden `_csrf` field, keeping the cookies.
- `keycloak`: the login URL redirects to a Keycloak login page, which is filled in with the fields `username` and `password`.

A login needs `allowedDomains`, so the cookie goes to the site only, and an `excludedUrlPatterns` entry for the logout URL, or the crawler ends its own session. A login that needs JavaScript, MFA or a CAPTCHA is not supported.

## Importing a YAML profile

```bash
bin/console firecrawl:crawl-profile:import config/crawl/example.yaml [--name=NAME] [--connection=REF]
```

Creates the profile or updates the one of that name. The name defaults to the file name without `.yaml` or `.dist.yaml`, the connection to the single active `firecrawl` connection. The file uses snake_case keys; lists are YAML lists:

```yaml
discover:
    seeds: ['https://www.example.org/']
    allowed_domains: [www.example.org]
    excluded_url_patterns: ['/user/logout']
    max_depth: 3
    limit: 500
    file_extensions: [pdf, docx]
    opaque_download_hints: ['/download/']
    file_domains: [cdn.example.org]
crawl:
    web:
        excluded_tags: [nav, footer]
        excluded_selector: '.cookie-banner'
    files:
        enabled: true
        converters: {csv: pandas}
auth:
    type: yii2-form
    login_url: 'https://www.example.org/user/login'
    username_env: CRAWL_USER
    password_env: CRAWL_PASSWORD
```

The further keys are `excluded_domains`, `crawl.web.wait_for`, `crawl.files.max_bytes`, `pdf_page_markers` and `ocr`, and `auth.username_field` and `password_field`. The username and password are read once from the environment variables named in `username_env` and `password_env` (default `CRAWL_USER` and `CRAWL_PASSWORD`) and stored with the profile, the password encrypted. The `import` section is not part of the file; set it through the API.

See also: [import.md](import.md), [connections.md](connections.md), [crawl-onboarding.md](crawl-onboarding.md)
