<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:32:41 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [configuration.md](configuration.md) | Bundle tree, what the host application provides, environment variables, prepended configuration |
| [permissions.md](permissions.md) | Permission attributes, the container tag, writing a voter |
| [connections.md](connections.md) | Connection types `firecrawl` and `file-converter`: schemas, name uniqueness, health probes |
| [console-commands.md](console-commands.md) | All console commands with arguments and options, including the seed commands |
| [client.md](client.md) | Firecrawl client, connection resolver and the fake client for application tests |
| [pass-through.md](pass-through.md) | The four synchronous pass-through operations |
| [jobs.md](jobs.md) | Job reference table: start, sync, scan |
| [import.md](import.md) | The import port `PageImporterInterface` and how a crawl result is imported |
| [crawl-profiles.md](crawl-profiles.md) | Crawl profiles: sections, discover, crawl, import, login, file conversion, YAML import |
| [crawl-onboarding.md](crawl-onboarding.md) | The crawl onboarding MCP tools and an example agent |
| [architecture.md](architecture.md) | Service wiring, container tags, input schemas |
| [migrations.md](migrations.md) | Tables, migration classes, ordering, existing installations |
| [upgrading.md](upgrading.md) | Upgrade steps for breaking releases |
| [development.md](development.md) | Running the tests |

Where to start: [configuration.md](configuration.md) and [permissions.md](permissions.md), because the container needs the import port and every request is denied without a voter.
