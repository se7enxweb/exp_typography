# Contributing to exp_typography

Thank you for helping. This guide covers how to propose changes so they can be merged quickly and kept working.

## Before you start

- For a bug, open an issue with the version, the PHP version, the exact input text, the content language, what you
  got and what you expected. A wrong conversion is easiest to fix with a one-line test case.
- For a new language profile or a new rule, open an issue first: profiles and settings are public interface.
- Security problems: never in an issue, see [SECURITY.md](SECURITY.md).

## Working on the code

```bash
git clone https://github.com/se7enxweb/exp_typography.git
cd exp_typography
php tests/run.php
for f in $(find . -name '*.php'); do php -l "$f"; done
```

## Rules of the code

- PHP 7.4 syntax as the floor (no `match`, no constructor promotion, no union types, no nullsafe operator); lint on
  7.4 and on the newest PHP.
- The engine (`classes/exptypographyconverter.php`, `exptypographyprofile.php`, `exptypographyhtml.php`,
  `exptypographyxml.php`) needs no kernel class: keep it that way so `tests/run.php` runs anywhere.
- Every rule change needs a test in `tests/run.php`, including the idempotency loop (a second run changes nothing).
- Only text changes: never rewrite markup, attributes or protected elements.
- No `style` attributes or `<style>` blocks in templates; use the admin design's shared classes.
- Every visible string through `ezpI18n::tr()` / `|i18n( 'extension/exp_typography' )`.

## Commits and pull requests

- Small, focused commits. Messages start with `Added:`, `Updated:`, `Removed:` or `Renamed:` and say what changed
  and why.
- A release raises the version in `ezinfo.php`, `extension.xml`, `composer.json` and `doc/CHANGELOG.md` together.
  Tags are never moved: a mistake is fixed by the next version.
