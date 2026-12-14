<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Permissions

[Documentation index](README.md) · [Package README](../README.md)

Every operation checks a permission attribute with `is_granted()`, not a role. Which roles hold a permission is decided by the application, so the bundle ships no default. The console commands check nothing: whoever runs them has shell access already.

| Permission | Constant on `Dmstr\Firecrawl\Security\FirecrawlPermissions` | Operations |
|---|---|---|
| `firecrawl:passthru:execute` | `PASSTHRU_EXECUTE` | `POST /firecrawl/scrape`, `/firecrawl/map`, `/firecrawl/crawl`, `/firecrawl/batch_scrape` |
| `firecrawl:job:read` | `JOB_READ` | `GET /refs/firecrawl_jobs`, `GET /refs/firecrawl_jobs/{id}` |
| `firecrawl:job:write` | `JOB_WRITE` | `POST /refs/firecrawl_jobs`, `POST /refs/firecrawl_jobs/{id}/sync`, `POST /refs/firecrawl_jobs/scan`, `POST /refs/firecrawl_jobs/{id}/import` |
| `firecrawl:onboarding:use` | `ONBOARDING_USE` | the MCP tools `crawl_sample_start`, `crawl_sample_analyze`, `crawl_map_site`, `crawl_onboarding_reply` |
| `firecrawl:profile:manage` | `PROFILE_MANAGE` | every operation of `/admin/crawl_profiles`, including the actions `{id}/discover`, `{id}/crawl` and `{id}/import`, and `GET /admin/crawl_url_lists`, `GET /admin/crawl_url_lists/{profile}` |

With API Platform's usual `/api` prefix the routes are `/api/...`. The bundle requires Symfony SecurityBundle: without it API Platform ignores the `security` expressions and the resources would be open to anyone.

Two permissions reach further than their name suggests:

- `firecrawl:job:write` includes the import, which creates, replaces and removes documents through the application's [import port](import.md), although the application's own document operations have their own permission. Grant it only to roles that may write documents.
- `firecrawl:profile:manage` covers profiles that hold a site's login and the import action of a profile, which writes documents as well.

The discovery documents (the OpenAPI document, `/api/docs.jsonld`, the entrypoint `/api`) are filtered per caller by dmstr/api-platform-utils-bundle: an operation is listed only for a caller whose permissions allow it, so a client reads them after login. Calling an operation is unaffected.

## The voter contract

The bundle declares its permission strings via the container tag `za7_core.permission` (attribute `permission`) on the carrier service `FirecrawlPermissions`. A platform bundle can collect this tag and map the permissions to roles in its configuration. The tag is a plain string, so the bundle depends on no such package: without a collector the tag has no effect. For example, a voter configured under `za7_core.permissions` takes:

```yaml
za7_core:
    permissions:
        firecrawl:passthru:execute: [ROLE_ADMIN]
        firecrawl:job:read: [ROLE_ADMIN]
        firecrawl:job:write: [ROLE_ADMIN]
        firecrawl:onboarding:use: [ROLE_ADMIN]
        firecrawl:profile:manage: [ROLE_ADMIN]
```

Without any voter that supports the attributes, all access is denied: 403 for authenticated requests, administrators included, and 401 or a login redirect for anonymous ones. This is deliberate: a missing voter fails closed.

## A minimal voter

Without such a platform bundle, the smallest voter grants all five permissions to one role:

```php
<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, mixed> */
final class FirecrawlVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return str_starts_with($attribute, 'firecrawl:');
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return \in_array('ROLE_ADMIN', $token->getRoleNames(), true);
    }
}
```

With autoconfiguration the voter is registered automatically. `getRoleNames()` does not resolve the role hierarchy; inject `RoleHierarchyInterface` if a parent role should grant the permissions too.

The MCP tools are served through an endpoint of dmstr/mcp-endpoint-bundle, which checks its own required permission first; the caller needs that one and `firecrawl:onboarding:use`.

See also: [configuration.md](configuration.md), [crawl-onboarding.md](crawl-onboarding.md), [import.md](import.md)
