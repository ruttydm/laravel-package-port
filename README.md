# Laravel Package Port Status

Laravel now has versions beyond PHP. This site lists Laravel PHP packages and whether each has been ported to the other languages Laravel runs in (currently **Rust** and **Go**), so you can look up any package and see what's ready and what's still waiting on someone to build it. Coverage percentages are measured across the top 200 packages by monthly downloads; any Laravel package with at least 1,000 monthly downloads can be added.

## How it works

There is no database. Everything lives in flat files in [`data/`](data) so anyone can update it with a pull request:

```
data/
├── languages.json          # The language columns (Rust, Go, …)
├── stats.json              # Packagist downloads and stars (generated, don't edit by hand)
├── library-stats.json      # Rust/Go releases, framework versions, parity (generated)
├── reviewers.json          # Who may mark a library as verified
├── schema/                 # JSON schemas for editor autocomplete and validation
├── capabilities/
│   └── {slug}.json         # Needs such as roles-and-permissions, grouped by area
├── libraries/
│   └── {language}/{owner}/{slug}.json   # Rust/Go libraries that aren't just a port entry, such as native ones
└── packages/
    └── {vendor}/{package}.json   # One file per PHP package, with its ports and capabilities
```

- **Rows** are packages in `data/packages/`.
- **Columns** are languages in `data/languages.json`.
- **Cells** are the `ports` entries in each package file. A missing entry means "needs port".

The site has two views:

- **Package directory** (`/`, the home page): for someone building in Rust or Go, a search across every package by name, by the PHP package it replaces, or by what it does (capabilities are listed below the search bar), the most popular packages per language, including native ones with no PHP original, with trust signals (official, verified, latest release, framework version, parity).
- **Package port status** (`/ports`): every PHP package and whether it has a Rust or Go port, with coverage across the top 200. Paste a composer.json to see the closest Rust or Go package for each dependency.

For people and agents:

- **JSON API** at `/api/v1`: packages, capabilities, libraries, `resolve?package=spatie/laravel-permission&language=go`, and `POST composer-plan?language=go` with a composer.json body. Read-only.
- **MCP server** at `/mcp` (HTTP; setup on `/agents`), with the tools `search_catalog`, `find_equivalent`, `get_capability`, `get_library` and `plan_composer_migration`.
- The original flat dump is still at `/packages.json`.

## Contributing

Know of a port? Click **Edit** next to a package on the site, add it, and open a PR. See [CONTRIBUTING.md](CONTRIBUTING.md) for what counts as a port, statuses, which packages we track, and adding languages.

The list is maintained with help from [Amp](https://ampcode.com), an AI coding agent. It checks GitHub for new ports every hour and reviews pull requests against the rules in CONTRIBUTING.md, so you may see automated replies posted from Matt Stauffer's account. See [How this list is maintained](CONTRIBUTING.md#how-this-list-is-maintained).

## Development

```bash
composer setup
composer dev
php artisan test
```

Download and star counts are refreshed from Packagist with `php artisan ports:refresh-stats`. A scheduled GitHub Action does this weekly and opens a PR.

## License

MIT. See [LICENSE](LICENSE).
