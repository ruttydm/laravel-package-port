# Contributing

Thanks for helping track the Laravel ecosystem beyond PHP! All of the data on the site lives in flat JSON files in [`data/`](data). There's no database, so most contributions are a one-file pull request you can make right in GitHub's web editor.

## How this list is maintained

Matt Stauffer maintains this list with help from [Amp](https://ampcode.com), an AI coding agent, so don't be surprised to see automated replies:

- **Hourly port check.** Every hour, Amp searches GitHub for new Laravel for Rust and Laravel for Go repositories, matches them to the packages on the list (adding the PHP package when it qualifies and isn't listed yet), and commits the ones that qualify straight to `main`. If your port shows up on the site before your pull request is merged, that's why, and your PR may be closed as a duplicate.
- **Pull request review.** Amp also reviews pull requests against the rules in this file, then merges them, closes them with a reason, applies a corrected version, or flags them for Matt. Its comments are posted from Matt's GitHub account and say they're automated.

Both follow the same rules as everyone else, all described below:

- A port must be a real, usable Laravel for Rust or Laravel for Go library, not an app, demo or general-purpose library.
- The original author's port is always the main entry. Otherwise the main entry is the most complete direct port, covering roughly 75% or more of the package. Everything else goes under `alternatives`, and entries are promoted or demoted as ports improve.
- New packages need at least 1,000 monthly Packagist downloads. Coverage numbers only count the top 200 by monthly downloads.

Matt reads every thread. If a decision looks wrong, reply on the pull request and a human will take a look.

## Reporting a port

Found (or built) a Rust or Go port of a package? Open its file in `data/packages/{vendor}/{package}.json` (or click **Edit** on its row on the site) and add an entry to `ports`, keyed by the language:

```json
{
    "$schema": "../../schema/package.schema.json",
    "name": "spatie/laravel-permission",
    "description": "Permission handling for Laravel 12 and up",
    "repository": "https://github.com/spatie/laravel-permission",
    "first_party": false,
    "ports": {
        "rust": {
            "status": "ported",
            "name": "laravel-permission-rust",
            "url": "https://github.com/spatie/laravel-permission-rust",
            "official": true,
            "notes": "Roles and permissions; no wildcard permissions yet."
        },
        "go": {
            "status": "in-progress",
            "url": "https://github.com/someone/go-permission"
        }
    }
}
```

Any language you leave out of `ports` shows as **Needs port**.

### What counts as a port

A port must be a real, usable library for [Laravel for Rust](https://github.com/laravel/rust-framework) or [Laravel for Go](https://github.com/laravel/go-framework): published source code with install instructions that plugs into the framework. We don't list apps, demos, tutorials, course projects, starter kits, personal sites, or empty repositories. General-purpose Rust or Go libraries that aren't built for Laravel can only be listed under `alternatives` (see [More than one port](#more-than-one-port)).

Before opening a pull request, check that the package's file doesn't already list your repository's URL as its main entry or under `alternatives`.

### Official and community ports

Set `"official": true` when the package's original author made the port: the same person or organization that owns the package's repository or Composer vendor (for example `spatie/laravel-csp-rust` for `spatie/laravel-csp`, or `barryvdh/go-laravel-debugbar` for `barryvdh/laravel-debugbar`). A port by a different account also counts as official when the original repository or its README links to it as the official port, or when the author hosts it on their own site (for example Flux for React on fluxui.dev for `livewire/flux`). Leave the flag out for ports by anyone else, which the site labels as community ports (for example `rivervo/laravel-cashier`, a port of `laravel/cashier` that isn't by the Laravel team), even when they port the package one-for-one. Only `ported` and `in-progress` entries are labeled; both kinds count the same in every total.

`official` works on entries under `alternatives` too.

### Statuses

| Status           | Use it when…                                                                 | `url` required? |
|------------------|------------------------------------------------------------------------------|-----------------|
| `ported`         | A usable port exists.                                                        | Yes             |
| `in-progress`    | Someone is actively building one, or its README says it's unfinished or unreleased. Link to the repo, issue, or PR. | Yes |
| `built-in`       | The framework in that language already covers it, so no package is needed.  | No, but add `notes` |
| `not-applicable` | The package only makes sense in PHP (e.g. a PHP static analyzer).            | No, but add `notes` |
| `needs-port`     | Nothing exists yet. This is the default, so you rarely need to write it.     | No              |

An early release that works, such as a v0.x or beta version, counts as `ported`.

### More than one port

If a package has several ports, list the extras under `alternatives`. The main entry should always be the port that's the best choice for someone picking one today, so it changes as ports appear and improve:

- When the original author has a port, it is always the main entry, even if it is still `in-progress` and a community port is more complete.
- Otherwise, the main entry is the most complete direct port (see below).
- When a better port appears, promote it and move the previous main entry into `alternatives`. When the main entry falls behind, or turns out not to port this package, demote it the same way. A pull request that does this should explain why the new main entry is the better choice.
- A community port only replaces another community port as the main entry when it is clearly more complete: it has several substantial features of the package that the current main entry lacks, and keeps up with it on almost everything else. Catching up, or pulling ahead by one command or feature, isn't enough; on a close call the current main entry stays. We check each feature in the code of a tagged release, so comparison tables in pull requests help us review but don't decide it.
- Never remove a port, and never replace an official main entry with a community port.

```json
"rust": {
    "status": "ported",
    "name": "spatie-laravel-permission",
    "url": "https://github.com/spatie/laravel-permission-rust",
    "official": true,
    "alternatives": [
        { "name": "laravel-permission", "url": "https://github.com/rivervo/laravel-permission" }
    ]
}
```

Be picky about the main entry. It should be the original author's port, or a port that covers the vast majority (roughly 75% or more) of the package's features, including its Laravel integration. A package that is only similar, covers part of the package (one provider, one country, no Laravel integration), ports a different package, or is a general-purpose library goes under `alternatives` instead, even when there is no main entry. Keep the status as `needs-port` (or `built-in` / `not-applicable`) and explain the gap in `notes`:

```json
"go": {
    "status": "needs-port",
    "notes": "No Laravel port yet. `github.com/yeqown/go-qrcode/v2` is a general-purpose library, not a Laravel package.",
    "alternatives": [
        { "name": "github.com/yeqown/go-qrcode/v2", "url": "https://github.com/yeqown/go-qrcode" }
    ]
}
```

## Adding a package

The site aims to be the place to look up any Laravel package's ports, so you're welcome to add yours even if it's small. Packages are ranked by **monthly** Packagist downloads (total downloads favor packages that peaked years ago). The coverage percentages at the top of the site only count the **top 200** by that ranking, so adding smaller packages never changes what those numbers measure. Everything else is listed and searchable below them.

A new package must:

- have at least **1,000 monthly downloads** on Packagist,
- be built for Laravel: not a general-purpose PHP library, not a framework internal such as `illuminate/*`, and not a package that mostly arrives as another package's dependency,
- not be a plugin or add-on of a package we already track (for example a single Socialite provider), or a renamed copy of one,
- not be a product built on Laravel, such as a CMS,
- be maintained: not abandoned on Packagist, with a release in the last two years.

Packages aren't removed when their downloads drop. They just move down the list, and in or out of the top 200, as download counts change.

To add one, create `data/packages/{vendor}/{package}.json`. The file path must match the Composer package name. Copy an existing file as a starting point and fill in:

- `name`: the Composer package name
- `description`: a one-line description (the Packagist description is fine)
- `repository`: the source repository URL
- `first_party`: `true` for packages maintained by the Laravel team
- `abandoned`: `true` if Packagist marks it abandoned (optional)
- `ports`: `{}` if you don't know of any ports

Leave download and star counts alone. They're pulled from Packagist automatically into `data/stats.json`.

## Adding a language

Add an entry to [`data/languages.json`](data/languages.json):

```json
{
    "key": "elixir",
    "name": "Elixir",
    "framework": "The Laravel-style framework's name",
    "framework_url": "https://..."
}
```

A new column will appear on the site, with every package marked **Needs port**.

## Checking your change

Your editor should autocomplete and validate package files using the JSON schema at [`data/schema/package.schema.json`](data/schema/package.schema.json). CI runs the full validation on every pull request. To run it locally:

```bash
composer install
php artisan test --filter=CatalogData
```

Failures say exactly which file is wrong and why.

## Working on the site itself

```bash
composer setup     # install, build assets
composer dev       # run the dev server
php artisan test   # run the tests
php artisan ports:refresh-stats   # re-pull download/star counts from Packagist
```
