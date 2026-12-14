# Exponential Typography (exp_typography)

Editors type straight quotes. Readers expect “curly” ones, real apostrophes, en and em dashes and an ellipsis
character, in the conventions of the text's own language: “English”, „Deutsch“, « français », „polski”.
exp_typography gives an Exponential site three ways to get there:

| Way | When it runs | Changes the stored content? |
|---|---|---|
| **Workflow event** "Typography" | on content / publish / before, for the version being published | yes, the published version |
| **Template operator** `typography` | when a template renders | no |
| **Command line converter** `ext:exp_typography:convert` | once, for content that exists already, with `--dry-run` and a diff report | yes, in place |

Plus an editor page, **exp_typography/preview**, where anyone with the policy can paste text, pick a language and
see exactly what the three produce.

## What it converts

| Input | en | de | fr |
|---|---|---|---|
| `"quote"` | “quote” | „quote“ | « quote » (narrow no-break spaces) |
| `'inner'` | ‘inner’ | ‚inner‘ | “inner” |
| `don't`, `l'homme` | don’t | geht’s | l’homme |
| `'90s`, `'tis`, `rock 'n' roll` | ’90s, ’tis, rock ’n’ roll | | |
| `6' board`, `12" wide`, `5'10"` | 6′ board, 12″ wide, 5′10″ | | |
| `--`, `---`, `a - b` | –, —, a – b | | |
| `...` | … | | |
| `Oui ?` | | | Oui ? (narrow no-break space) |

Profiles exist for English, German, French, Polish, Dutch, Spanish and Portuguese (Brazil and Portugal); every
character can be changed and new profiles added in `exp_typography.ini`.

It is safe by construction:

- **Only text changes.** Rich text is read as a DOM; only text nodes are rewritten, so element names, link targets,
  anchors, classes and custom attributes are never touched. HTML in the operator is tokenized the same way: tags are
  copied byte for byte.
- **Code stays code.** `literal`, `embed`, and every custom tag (unless you list it as prose) are never entered in
  rich text; `code`, `pre`, `kbd`, `samp`, `var`, `script`, `style`, `textarea`, `svg`, `math`, anything with the
  class `exp-typography-off` or `translate="no"` are never entered in HTML. URLs, e-mail addresses and `` `inline
  code` `` are protected in any text, so are `<tags>` and `{template tags}` in plain text, and so are `--options`,
  `<!--` and `-->`.
- **Context across tags.** A quote next to a tag (`"<strong>bold</strong>"`) sees the text on the other side, so it
  gets the right direction. Quote state resets at each paragraph.
- **Idempotent.** A second run changes nothing; unchanged rich text is returned as the original string.

## Install

```bash
composer require se7enxweb/exp_typography
```

Activate the extension (settings/override/site.ini.append.php):

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_typography
```

Then regenerate the autoloads and clear the caches:

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-all
```

Step by step, including the workflow: [doc/INSTALL.md](doc/INSTALL.md).

## Use

**On publish.** Setup, Workflows: add the event "Typography (quotes, dashes, ellipses)" to a workflow and connect
it to content / publish / before (Setup, Triggers). Leave its attribute list empty to use
`[Conversion] Attributes[]`, or give it its own; limit it to subtrees if you like.

**On output**, without changing content:

```smarty
{$node.data_map.body.content.output.output_text|typography}
{$node.name|wash|typography( $node.object.current_language )}
{$text|typography( 'ger-DE', 'text' )}
```

**Existing content:**

```bash
php console ext:exp_typography:convert --dry-run --report=var/log/typography.diff
php console ext:exp_typography:convert --subtree=2 --attributes=article/body
```

All options and examples: [doc/USAGE.md](doc/USAGE.md).

## Configuration

`settings/exp_typography.ini.append.php`, commented in place:

- `[Conversion] Attributes[]` class/attribute pairs in scope (`any` or `*` as a wildcard), `Datatypes[]`, and the
  switches `Quotes`, `Dashes`, `Ellipsis`, `Primes`.
- `[XmlSettings] ConvertCustomTags[]` custom tags whose content is prose; `ProtectedElements[]` more elements to skip.
- `[LanguageSettings] LocaleMap[]`, `DefaultProfile`: content language to profile.
- `[Profile_<name>]` the characters of one profile (`U+XXXX` notation for spaces).
- `[OperatorSettings] Enabled`.

The request-shield rule file for the preview page is in [rules/exp-typography.rules](rules/exp-typography.rules).

## Compatibility

| Exponential | PHP | Status |
|---|---|---|
| Exponential 6.x | 7.4 - 8.6 | supported, tested on 6.0.15 |

Older installs (4.7, 5.4 legacy): the classes, the event, the operator and the converter use only long-standing
kernel APIs and run unchanged on PHP 7.4 or later; the preview page is styled for the admin4 design and falls back
to plain markup in older admin designs. The console command is an Exponential 6 feature: on older installs run
`php extension/exp_typography/bin/php/convert.php` directly.

## Tests

```bash
php tests/run.php
```

Over 450 checks without a kernel or database: contractions, decades, primes, nested quotes, quotes next to tags,
protected code and URLs, every language profile, settings overrides, HTML and rich text modes, idempotency.

## License

GNU General Public License v2.0 or later, see [LICENSE](LICENSE). Copyright (C) 1998 - 2026 Exponential Foundation and 7x.
