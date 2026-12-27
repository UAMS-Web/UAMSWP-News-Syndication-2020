# UAMSWP News Syndication 2020

A WordPress plugin that shows news posts from another WordPress site, from this site, or from both, through the `[uamswp_news]` shortcode, as headlines, excerpts, cards, a grid, side-by-side items or full articles.

The documentation (a walkthrough, guides, every shortcode attribute, the developer hooks and troubleshooting) is in the [wiki](https://github.com/UAMS-Web/UAMSWP-News-Syndication-2020/wiki).

## Requirements

- WordPress 6.8 or later
- PHP 8.2 or later

## Installation

1. Download the source code zip of the latest release from [Releases](https://github.com/UAMS-Web/UAMSWP-News-Syndication-2020/releases).
2. In WordPress, go to **Plugins**, **Add New Plugin**, **Upload Plugin**, choose the zip and install it.
3. Activate **UAMSWP News Syndication (2020)**.
4. Add a shortcode to a page: see [Your first news list](https://github.com/UAMS-Web/UAMSWP-News-Syndication-2020/wiki/Your-first-news-list).

## Tests

```bash
composer install
composer test:unit
```

The PHP floor is 8.2 and the development PHP is 8.4 (`config.platform.php` in `composer.json`). The harness is still PHPUnit 9; the move to Pest is its own ticket.

## Code quality

```bash
composer test:refactor
composer stan
composer test:pint
```

Rector, PHPStan and Pint come from the shared `code-quality` standard. `composer refactor` and `composer pint` apply the changes the two checks report.

## Continuous integration

Pull requests are gated by the GitHub Actions workflow in [`.github/workflows/ci.yml`](.github/workflows/ci.yml). It runs on every pull request, on pushes to `master`, and weekly, and calls the shared chain in `UAMS-Web/uams-ci-workflows` at a pinned release tag. The chain runs:

- Pint, Rector (dry run), PHPStan and the Unit suite on PHP 8.4.
- Mutation testing over `includes/`: only the changed files on a pull request or a push, everything on the weekly run.
- A parse of every shipped PHP file on PHP 8.2, the oldest supported version.
- A check that a GitHub download holds only what the plugin runs.
- Repository checks: `composer.lock` freshness, unedited synced files, no emoji in the docs, and every workflow job listed under `CI`.

A failing job fails the `CI` check, which `master` requires.

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Josh Daugherty
- Todd McKee
- Brent Passmore
