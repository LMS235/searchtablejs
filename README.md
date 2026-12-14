# DokuWiki Searchtablejs Plugin

Adds a filter field above a table: only the rows that contain the entered text are shown.
Filtering is done in the browser with JavaScript, the page is not reloaded.

Originally written by Robert Henjes (https://github.com/xdreamer/searchtablejs).

**This is an unofficial fork** with bug fixes, security fixes and new features. It is not the
version listed on dokuwiki.org, it is provided as is - use it if you like. The documentation at
https://www.dokuwiki.org/plugin:searchtablejs describes the original plugin, this README describes
the fork.

## Requirements

- DokuWiki 2026-07-14 "Mort" or newer (PHP 8.2 or newer); installations on older DokuWiki
  versions keep the former searchtablejs release
- JavaScript in the browser

## Usage

```
<searchtable>
^ Test ^ Col1 ^ Col2 ^
| Row1 | Val1 | Val2 |
| Row2 | Val3 | Val4 |
</searchtable>
```

Combined with the [sortablejs plugin](https://www.dokuwiki.org/plugin:sortablejs):

```
<searchtable>
<sortable>
^ Test ^ Col1 ^ Col2 ^
| Row1 | Val1 | Val2 |
</sortable>
</searchtable>
```

| Syntax                                   | Meaning                                                            |
|------------------------------------------|--------------------------------------------------------------------|
| `<searchtable>...</searchtable>`         | filter field above the tables inside                               |
| `<searchtable text>...</searchtable>`    | as above, the container gets the CSS class `searchtext` (own CSS)  |
| `<nosearchtable>...</nosearchtable>`     | no filter field for the tables inside, with the setting `alltables` |

- The search ignores upper and lower case and searches the text as it is shown (not link targets
  or HTML).
- A row is shown if it contains the input (default) or all words of the input (setting `multiword`).
- Header rows are never hidden: the rows in `<thead>` (DokuWiki puts the header rows at the top of
  a table there) or, for tables without, the first row. Rows in `<tfoot>` (e.g. bottom rows of the
  sortablejs plugin) are not hidden either.
- Rows connected by a cell with rowspan (`:::`) are shown or hidden together.
- All tables inside one `<searchtable>` are filtered by its field.
- While filtering, the number of found rows is shown next to the field (setting `showcount`).
- Filtering starts shortly after the last key stroke, Enter filters at once.

## Settings

| Setting     | Default | Meaning                                                                         |
|-------------|---------|---------------------------------------------------------------------------------|
| `multiword` | off     | on: a row must contain all words of the input, in any order and cell; `"quoted text"` is one phrase. Off: the input is one phrase, like in former versions |
| `showcount` | on      | show the number of found rows next to the field while filtering                |
| `alltables` | off     | every table in the page content gets a filter field (not in the sidebar), not only tables in `<searchtable>`; exclude tables with `<nosearchtable>` |

## Compatibility

An update must not change pages that work. Everything that worked with former versions works the
same way:

- The syntax is unchanged, `<searchtable text>` still adds the class `searchtext`.
- The classes `div.searchtable`, `form.searchtable` and `input.searchtable` are unchanged, own CSS
  keeps working.
- By default the input is searched as one phrase, ignoring upper and lower case, like before.
  Searching for words is a setting (`multiword`, default off).
- In tables without `<thead>` the first row is never hidden, like before.
- Without filter text the page looks like before: the number of found rows is only shown while
  filtering, `alltables` is off by default.
- Pages cached by former versions (with the old inline JavaScript) keep working. The JavaScript
  functions `searchtable.filterall()`, `filterwords()`, `filtersingle()` and `getTableByID()` are
  kept.
- Headings, code blocks and other wiki text inside `<searchtable>` are rendered like before.

Changed on purpose, because it was broken before:

- The text after `<searchtable` is escaped. Before, quotes and HTML in it were written into the
  page unescaped (stored cross-site scripting).
- The text of the cells is searched as it is shown: `&` or `<` find `&` or `<`; HTML entities
  (`amp`) and link targets no longer match. Before, the HTML source without tags was searched.
- Rows connected by rowspan are shown or hidden together. Before, hiding a row with a rowspan cell
  destroyed the layout of the table.
- All tables inside `<searchtable>` are filtered. Before, only the first one was.
- All header rows in `<thead>` stay visible. Before, only the first row did.
- The label "Filter:" is part of the form: it is linked with the field, shown in the same line,
  translated and hidden in print together with the field. Before, it was printed without the field.
- `<searchtable>` is no longer placed inside a paragraph (invalid HTML, an empty paragraph above
  the field).
- Headings inside `<searchtable>` are part of the table of contents and have unique ids and correct
  section edit buttons; links inside are found for backlinks; the text is part of the page
  description and other output formats. Before, this content was rendered separately.
- Pasting with the mouse or clearing the field filters too. Before, only key strokes did.

## Installation

The extension manager installs and updates the original plugin from dokuwiki.org, not this fork.
Install the fork manually, it replaces an installed original (same folder `lib/plugins/searchtablejs/`):

- Extension manager, tab *Manual Install*, URL
  `https://github.com/LMS235/searchtablejs/archive/refs/heads/master.zip`, or
- download the ZIP and upload it there, or unpack it into `lib/plugins/searchtablejs/` - if the
  folder is called different it will not work!

Updates of the fork are installed the same way. Existing pages keep working, see
[Compatibility](#compatibility). Please refer to https://www.dokuwiki.org/plugins for additional
info on how to install plugins in DokuWiki.

## Changes in this fork (2026-12-14)

Fixes and features from the issues of the original repository and the plugin page:

- Stored cross-site scripting via the text after `<searchtable` (security notice of 2026-06-16 on
  https://www.dokuwiki.org/plugin:searchtablejs)
- Setting `multiword`: search for words ([#1](https://github.com/xdreamer/searchtablejs/issues/1))
- Number of found rows next to the field ([#3](https://github.com/xdreamer/searchtablejs/issues/3))
- Links inside `<searchtable>` are found for backlinks ([#5](https://github.com/xdreamer/searchtablejs/issues/5))
- Setting `alltables` and `<nosearchtable>` ([#7](https://github.com/xdreamer/searchtablejs/issues/7))
- Table of contents with headings inside `<searchtable>` ([#13](https://github.com/xdreamer/searchtablejs/issues/13))
- Tables with rowspan ([#14](https://github.com/xdreamer/searchtablejs/issues/14))
- Works with current DokuWiki versions ([#4](https://github.com/xdreamer/searchtablejs/issues/4), [#6](https://github.com/xdreamer/searchtablejs/issues/6), [#18](https://github.com/xdreamer/searchtablejs/issues/18)) and with dtable ([#11](https://github.com/xdreamer/searchtablejs/issues/11)) and edittable ([#2](https://github.com/xdreamer/searchtablejs/issues/2)) like before
- Correct version date for the extension manager ([#17](https://github.com/xdreamer/searchtablejs/issues/17), [#21](https://github.com/xdreamer/searchtablejs/issues/21))

Further changes:

- Requires DokuWiki 2026-07-14 "Mort" or newer; installations on older DokuWiki versions keep
  the former searchtablejs release
- Valid HTML, the label "Filter:" is translatable (English, German) and hidden in print
- No inline JavaScript in the page (works with a Content Security Policy without `unsafe-inline`)
- Faster filtering of large tables: the text of the rows is read once, filtering starts after the
  last key stroke, only changed rows are updated
- Removed the unused files of the TableFilter library (`tablefilter.js`, `TableFilter_EN/`) and
  the Eclipse project file
- Code style according to the DokuWiki coding standard (PSR-12), automated tests

----

Copyright (C) Robert Henjes, Florian Lamml

This program is free software: you can redistribute it and/or modify it under the terms of the
GNU General Public License as published by the Free Software Foundation, either version 3 of the
License, or (at your option) any later version. See the LICENSE file for details.
