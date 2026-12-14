# Using exp_typography

## The workflow event

The event works on the version being published, every translation in it, before the publish operation stores it.
For each attribute in scope (ezstring, eztext, ezxmltext) it converts the stored value with the profile of that
translation's language. The event never stops a publish: anything it cannot read stays as it is.

Event settings (Setup, Workflows, the workflow, Edit):

| Field | Meaning |
|---|---|
| Attributes to convert | `class/attribute` per line, `*` or `any` as a wildcard. Empty: `[Conversion] Attributes[]` |
| Only in subtrees | node ids, comma separated. Empty: everywhere. A first version counts by its parent node |

Each run with changes writes a debug notice (`Object 123 version 4: eng-GB:body (5), ger-DE:title (1)`).

## The template operator

```smarty
{* rendered rich text: HTML mode, the language of the current locale *}
{$node.data_map.body.content.output.output_text|typography}

{* a given content language *}
{$node.name|wash|typography( $node.object.current_language )}

{* plain text mode: protects <...> and {...} as well *}
{$text|typography( 'fre-FR', 'text' )}
```

Use it after `|wash`: the HTML mode reads `&quot;` and `&#039;` as straight quotes. Inside the HTML, mark a
part that must stay as typed with `class="exp-typography-off"` or `translate="no"`. `[OperatorSettings]
Enabled=disabled` makes the operator return its input unchanged.

The operator is the non-destructive choice: the stored text keeps what the editor typed, so search, exports and
the REST API see the original. It costs a pass over the HTML per render; view caching makes that negligible.

## The command line converter

```bash
php console ext:exp_typography:convert [options]
php extension/exp_typography/bin/php/convert.php [options]      # the same, without the console
```

| Option | Meaning |
|---|---|
| `--dry-run` | change nothing, print what would change |
| `--report=FILE` | also write the full diff (every changed text run, before and after) to FILE |
| `--quiet-diff` | print the summary only |
| `--attributes=LIST` | class/attribute list, comma separated (default `[Conversion] Attributes[]`) |
| `--class=LIST` | only these classes |
| `--subtree=NODE` | only below this node (default 1, everything); the node itself is included |
| `--object=IDS` | only these objects |
| `--language=CODE` | only this translation |
| `--limit=N` | stop after N objects |

It changes the **published version in place**: no new version, no workflow, no notification. Then it refreshes the
object names (URL aliases are left alone on purpose), clears the view caches of the object and re-indexes it.
Run it with `--dry-run` first, read the report, keep a database backup.

Example output:

```
DRY RUN, nothing is changed. Attributes: article/intro, article/body; subtree 59985
#62099 Legacy article [eng-US] article/body (ezxmltext, 8 changes)
  - "Straight quotes," the editor said, "are what everyone types." Don't worry...
  + “Straight quotes,” the editor said, “are what everyone types.” Don’t worry…
Dry run: 3 objects checked, 1 objects with changes, 2 attributes, 9 text runs would change
```

## The preview page

`/exp_typography/preview` (policy `exp_typography/preview`): paste text, choose a content language and plain text
or HTML input. It shows what the event and the converter store, what the operator renders, every changed text run
and the profile's characters. Nothing is stored.

## The rules in detail

- **Double and single quotes** open after white space, an opening bracket, a dash or another opening quote, and
  close after anything else. Inside a paragraph the engine counts open quotes, so `students' books` (no single
  quote open) gets an apostrophe while `'final'` gets a pair.
- **Apostrophes** between letters (`don't`, `l'homme`), before a two-digit year (`'90s`, `'05`) and in the
  elisions `'tis 'twas 'em 'cause 'til 'n' 'round 's 't`.
- **Primes** after a number that starts a word, when no quote of that kind is open: `6'`, `12"`, `5'10"`, `2'x4'`.
  `He said "it costs 10"` stays a quote. Switch off with `Primes=disabled`.
- **Dashes**: `---` em dash, `--` en dash, ` - ` between words a spaced en dash. `--option`, `<!--`, `-->`, runs of
  four or more, and hyphens in words stay. Number ranges (`1990-1995`) are not changed: a hyphen between digits
  may be a date, a phone number or an ISBN.
- **Ellipsis**: exactly three dots. Four or more stay (leaders, quotations with a full stop).
- **French spacing**: a narrow no-break space inside guillemets and in place of a space before `; : ! ?`. A colon in
  a time (`10:30`) has no space before it and stays.

## Pitfalls

- Run the converter once per site, after the event is in place; otherwise new content arrives straight again.
- Text in a custom tag is skipped unless the tag is listed in `[XmlSettings] ConvertCustomTags[]`.
- An ezstring used in a URL alias: the converter does not move URL aliases; the event runs before the first
  publish, so the alias is built from the converted name (quotes are dropped from aliases either way).
- A straight quote with white space on both sides is ambiguous and stays.
