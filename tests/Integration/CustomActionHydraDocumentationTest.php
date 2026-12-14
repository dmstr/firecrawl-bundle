<?php

// file generated with AI assistance: Claude Code - 2026-12-14 19:45:32 UTC

declare(strict_types=1);

namespace Dmstr\Firecrawl\Tests\Integration;

use ApiPlatform\Symfony\Bundle\Test\ApiTestCase;
use Dmstr\Firecrawl\Tests\Kernel\TestHeaderAuthenticator;

/**
 * The marked operations of the bundle are custom actions (`schema:Action`,
 * the operation name as `hydra:title`) in `/api/docs.jsonld`. The test
 * kernel sets `api_platform.serializer.hydra_prefix: true`, which the
 * per-caller discovery filter of dmstr/api-platform-utils-bundle needs, and
 * the document lists only what the caller's permissions allow. Boots the
 * kernel, needs no database.
 */
final class CustomActionHydraDocumentationTest extends ApiTestCase
{
    protected static ?bool $alwaysBootKernel = true;

    private const array EXPECTED = [
        'firecrawl_scrape',
        'firecrawl_map',
        'firecrawl_crawl',
        'firecrawl_batch_scrape',
        'firecrawl_job_sync',
        'firecrawl_job_scan',
        'firecrawl_job_import',
        'crawl_profile_discover',
        'crawl_profile_crawl',
        'crawl_profile_import',
    ];

    public function testAdminSeesExactlyTheMarkedOperationsAsActions(): void
    {
        // The default test user holds ROLE_ADMIN, which is mapped to every permission.
        self::assertEqualsCanonicalizing(self::EXPECTED, $this->bundleActions([]));
    }

    public function testJobStartIsNoAction(): void
    {
        self::assertNotContains('firecrawl_job_start', $this->allActions([]));
    }

    public function testCallerWithReadPermissionOnlySeesNoAction(): void
    {
        // ROLE_USER holds only firecrawl:job:read.
        self::assertSame([], $this->bundleActions([TestHeaderAuthenticator::HEADER_ROLES => 'ROLE_USER']));
    }

    /**
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private function bundleActions(array $headers): array
    {
        return array_values(array_filter(
            $this->allActions($headers),
            static fn (string $title): bool => str_starts_with($title, 'firecrawl_') || str_starts_with($title, 'crawl_profile_'),
        ));
    }

    /**
     * The `hydra:title` of every `schema:Action` anywhere in the document.
     *
     * @param array<string, string> $headers
     *
     * @return list<string>
     */
    private function allActions(array $headers): array
    {
        $response = static::createClient()->request('GET', '/api/docs.jsonld', ['headers' => ['Accept' => 'application/ld+json'] + $headers]);
        self::assertResponseIsSuccessful();
        $document = json_decode($response->getContent(), true, 512, \JSON_THROW_ON_ERROR);
        self::assertIsArray($document);
        self::assertNotEmpty($document['hydra:supportedClass'] ?? [], 'The Hydra documentation has no classes.');

        $titles = [];
        $walk = static function (array $node) use (&$walk, &$titles): void {
            if (\in_array('schema:Action', (array) ($node['@type'] ?? []), true)) {
                $titles[] = (string) ($node['hydra:title'] ?? '');
            }
            foreach ($node as $child) {
                if (\is_array($child)) {
                    $walk($child);
                }
            }
        };
        $walk($document);

        return $titles;
    }
}
