# Changelog

## 1.0.0 (2026-12-13)

- Added: typography engine with language profiles for English, German, French, Polish, Dutch, Spanish and
  Portuguese (Brazil and Portugal): quotes, apostrophes, primes, en and em dashes, ellipses, French spacing.
- Added: workflow event "Typography" for content / publish / before, with its own attribute list and subtrees.
- Added: template operator `typography` (HTML and plain text modes).
- Added: command line converter `ext:exp_typography:convert` with `--dry-run` and a diff report.
- Added: editor preview page `exp_typography/preview` and its request-shield rule file.
- Added: kernel-free test suite (`php tests/run.php`).
