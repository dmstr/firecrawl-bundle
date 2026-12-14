<?php

// file generated with AI assistance: Claude Code - 2026-12-14 19:45:15 UTC

declare(strict_types=1);

namespace Dmstr\Firecrawl\Tests\Unit\Metadata;

use ApiPlatform\Metadata\HttpOperation;
use ApiPlatform\Metadata\Resource\Factory\AttributesResourceMetadataCollectionFactory;
use Dmstr\ApiPlatformUtils\Metadata\CustomAction;
use PHPUnit\Framework\TestCase;

/**
 * Pins the set of HTTP operations marked as custom actions
 * (`extraProperties['custom_action'] === true`), read from the attribute
 * metadata of the bundle's resources without a container. Since
 * dmstr/api-platform-utils-bundle 0.8 only marked operations are listed as
 * `schema:Action` in `/api/docs.jsonld`; the marked set is every operation
 * whose URI template is deeper than `/resource` or `/resource/{id}`, the
 * operations the former path heuristic listed. MCP tools are not looked at.
 */
final class CustomActionMarkerTest extends TestCase
{
    /**
     * The custom actions, keyed as `METHOD uriTemplate` (uriTemplate without
     * the resource's route prefix, as the attributes factory leaves it).
     */
    private const array EXPECTED = [
        'POST /firecrawl/scrape',
        'POST /firecrawl/map',
        'POST /firecrawl/crawl',
        'POST /firecrawl/batch_scrape',
        'POST /firecrawl_jobs/{id}/sync',
        'POST /firecrawl_jobs/scan',
        'POST /firecrawl_jobs/{id}/import',
        'POST /crawl_profiles/{id}/discover',
        'POST /crawl_profiles/{id}/crawl',
        'POST /crawl_profiles/{id}/import',
    ];

    /**
     * Operations that must stay unmarked: the job start is the collection
     * POST of the job references, an ordinary create operation.
     */
    private const array UNMARKED = [
        'POST /firecrawl_jobs',
    ];

    public function testExactlyTheCustomActionsCarryTheMarker(): void
    {
        $marked = [];
        foreach (self::operations() as [$key, $operation]) {
            if (CustomAction::isCustomAction($operation)) {
                $marked[] = $key;
            }
        }

        self::assertEqualsCanonicalizing(self::EXPECTED, $marked);
    }

    public function testNoOperationCarriesANonTrueMarkerValue(): void
    {
        $invalid = [];
        foreach (self::operations() as [$key, $operation]) {
            $extra = $operation->getExtraProperties();
            if (\array_key_exists(CustomAction::MARKER, $extra) && true !== $extra[CustomAction::MARKER]) {
                $invalid[$key] = $extra[CustomAction::MARKER];
            }
        }

        self::assertSame([], $invalid, 'custom_action must be exactly true where it is set.');
    }

    public function testMarkedOperationsAreNamed(): void
    {
        foreach (self::operations() as [$key, $operation]) {
            if (CustomAction::isCustomAction($operation)) {
                // The operation name becomes hydra:title of the action.
                self::assertNotEmpty($operation->getName(), $key.' has no operation name.');
            }
        }
    }

    public function testUnmarkedOperationsExistAndStayUnmarked(): void
    {
        $byKey = [];
        foreach (self::operations() as [$key, $operation]) {
            $byKey[$key][] = $operation;
        }

        foreach (self::UNMARKED as $key) {
            self::assertArrayHasKey($key, $byKey, $key.' does not exist.');
            foreach ($byKey[$key] as $operation) {
                self::assertArrayNotHasKey(CustomAction::MARKER, $operation->getExtraProperties(), $key.' must not be marked.');
            }
        }
    }

    /**
     * All HTTP operations (not MCP tools) of the bundle's resources, as
     * `[METHOD uriTemplate, operation]` pairs; a list, so duplicates stay.
     *
     * @return list<array{string, HttpOperation}>
     */
    private static function operations(): array
    {
        $src = \dirname(__DIR__, 3).'/src';
        $files = [
            ...(glob($src.'/ApiResource/*.php') ?: []),
            ...(glob($src.'/Entity/*.php') ?: []),
            ...(glob($src.'/Entity/Refs/*.php') ?: []),
        ];

        $factory = new AttributesResourceMetadataCollectionFactory();
        $operations = [];
        foreach ($files as $file) {
            $class = 'Dmstr\\Firecrawl\\'.str_replace('/', '\\', substr($file, \strlen($src) + 1, -4));
            foreach ($factory->create($class) as $resource) {
                foreach ($resource->getOperations() ?? [] as $operation) {
                    if ($operation instanceof HttpOperation) {
                        $operations[] = [$operation->getMethod().' '.$operation->getUriTemplate(), $operation];
                    }
                }
            }
        }

        return $operations;
    }
}
