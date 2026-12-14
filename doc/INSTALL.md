# Installing exp_typography

## 1. Get the package

```bash
composer require se7enxweb/exp_typography
```

The Exponential legacy installer puts it in `extension/exp_typography`. Without Composer, clone
https://github.com/se7enxweb/exp_typography into `extension/exp_typography`.

## 2. Activate it

`settings/override/site.ini.append.php`:

```ini
[ExtensionSettings]
ActiveExtensions[]=exp_typography
```

```bash
php bin/php/ezpgenerateautoloads.php -e
php bin/php/ezcache.php --clear-all
```

On Exponential 6 the one command `php console exp:velocity deploy` does both and reloads PHP-FPM.

Requirements: PHP 7.4 to 8.6 with the dom and pcre extensions (mbstring is used when present).

## 3. Decide the scope

Copy the `[Conversion]` group of `extension/exp_typography/settings/exp_typography.ini.append.php` to
`settings/override/exp_typography.ini.append.php` and list your class/attribute pairs:

```ini
[Conversion]
Attributes[]
Attributes[]=article/title
Attributes[]=article/body
Attributes[]=any/short_description
```

Write `any` as the wildcard in a `.php` settings file: a star followed by a slash would end the PHP comment that
wraps the file.

## 4. Convert on publish (workflow)

1. Setup, Workflows, a workflow group, New workflow (or open the workflow that already runs on
   content / publish / before: a trigger takes one workflow, so add the event to that one).
2. Add the event **Typography (quotes, dashes, ellipses)**. Optional: its own attribute list (one class/attribute
   per line) and subtree node ids. Store.
3. Setup, Triggers: connect the workflow to `content` `publish` `before`, if it is not connected yet.

Publish an article with `"straight" quotes` in it: the published version has “typographic” ones.

## 5. Give editors the preview page

Roles: add the policy **exp_typography / preview** to the editors' role. The page is
`/exp_typography/preview` in the admin interface.

If the site runs exp_request_shield, copy `rules/exp-typography.rules` next to the main rule file and include it
after `exponential.rules` (`include exp-typography.rules`), then run `bin/request-shield test` on the main file.

## 6. Convert existing content (optional)

```bash
php console ext:exp_typography:convert --dry-run --report=var/log/typography-dry-run.diff
```

Read the report, then run it without `--dry-run`. See [USAGE.md](USAGE.md).
