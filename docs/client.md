<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Client

[Documentation index](README.md) · [Package README](../README.md)

## Firecrawl client

`FirecrawlClientFactoryInterface::create(array $configJson)` returns a `FirecrawlClientInterface` for one connection. Resolve the connection first with `FirecrawlConnectionResolver::resolve(?string $reference)`: an IRI, a full or partial UUID or a name; null selects the single active `firecrawl` connection and answers 422 when there is none or several. Every service of the bundle obtains its clients through the factory interface, so replacing it replaces every Firecrawl call.

```php
use Dmstr\Firecrawl\Client\FirecrawlClientFactoryInterface;
use Dmstr\Firecrawl\Connection\FirecrawlConnectionResolver;

$connection = $resolver->resolve('default');
$client = $factory->create($connection->getConfigJson());
$answer = $client->scrape(['url' => 'https://www.example.org/', 'formats' => ['markdown']]);
```

| Method | Request |
|---|---|
| `scrape(array $body)` | `POST /v2/scrape` |
| `map(array $body)` | `POST /v2/map` |
| `crawl(array $body)` | `POST /v2/crawl` |
| `batchScrape(array $body)` | `POST /v2/batch/scrape` |
| `getCrawl(string $id)` | `GET /v2/crawl/{id}` |
| `getBatchScrape(string $id)` | `GET /v2/batch/scrape/{id}` |
| `activeCrawls()` | `GET /v2/crawl/active` |
| `getUrl(string $absoluteUrl)` | `GET` of a `next` URL; scheme, host and port are replaced by the base URL's (SSRF guard), path and query are kept |

Bodies are forwarded verbatim as JSON, responses are decoded JSON objects. Every method throws `FirecrawlApiException` (`getStatusCode()`, `getResponseBody()` with up to 500 bytes) on HTTP >= 400 and on transport failures (status null, the Symfony transport exception as previous), and `FirecrawlProtocolException` (a subclass) when a 2xx body is not a JSON object.

## Fake client for application tests

`Dmstr\Firecrawl\Testing\FakeFirecrawlClientFactory` replaces the factory in tests. Nothing in `src/Testing/` is registered outside the test environment; under `when@test`, alias the factory interface to the fake (public service):

```yaml
when@test:
    services:
        Dmstr\Firecrawl\Testing\FakeFirecrawlClientFactory:
            public: true
        Dmstr\Firecrawl\Client\FirecrawlClientFactoryInterface:
            alias: Dmstr\Firecrawl\Testing\FakeFirecrawlClientFactory
```

A test fetches the fake from the container, scripts answers per method and path (optionally per base URL) and reads the recorded requests afterwards:

```php
$fake = static::getContainer()->get(FakeFirecrawlClientFactory::class);
$fake->serve('GET', '/v2/crawl/active', ['success' => true, 'crawls' => []]);
$fake->queue('POST', '/v2/crawl', ['success' => true, 'id' => 'job-1', 'url' => 'https://fc.example.org/v2/crawl/job-1']);
$fake->rejectCredentials('https://other.example.org');
// ... code under test ...
self::assertSame(1, $fake->getRequestCount(null, 'POST', '/v2/crawl'));
```

`serve()` answers persistently, `queue()` and `queueException()` once (FIFO), `failWith()` and `rejectCredentials()` make every call throw, `reset()` forgets everything. Unscripted calls throw a `\LogicException`, so a test never passes by accident. The complete API is documented on `FakeFirecrawlClientFactory`.

See also: [connections.md](connections.md), [pass-through.md](pass-through.md), [development.md](development.md)
