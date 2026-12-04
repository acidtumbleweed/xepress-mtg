# Magic: The Gathering for xepress

A plugin for [xepress](https://github.com/acidtumbleweed/xepress): Magic cards from [Scryfall](https://scryfall.com)
in your articles and pages. It used to ship with xepress; it lives here now, and installs like any other plugin.

## Installing

1. Download this repository as a `.zip` (**Code → Download ZIP** on GitHub, or a release's `.zip`).
2. In your site's admin, **Plugins → Install a plugin**, choose the `.zip` (your password is asked for).
3. Switch **Magic: The Gathering** on.

The folder name inside the `.zip` doesn't matter: `plugin.json` names the plugin `magic-cards`, so articles that used
its components before keep working. To update, install the newer `.zip` with **Replace** ticked.

## What it does

- **Card links.** In the editor, select a card's name and press 🃏 (or press it and type: names are suggested as you
  type). The link opens the card on Scryfall in a new tab; visitors who hover it see the whole card, with its set and
  price. Any link to a card's page on scryfall.com gets the same hover picture.
- **`[[Card name]]`** anywhere in the text becomes a card link as the page is shown: `[[Lightning Bolt]]`,
  `[[Lightning Bolt|M10]]` for a printing, `[[Lightning Bolt|M10|the Bolt]]` to show other words. Text in code is left
  alone.
- **Magic card** component (🧩 in the editor, or a theme region): a card's picture, rules text with mana symbols,
  and price; a printing by set code and collector number.
- **Magic decklist** component: a list pasted from Arena, MTGO or Moxfield (or typed: "4 Lightning Bolt"), grouped by
  card type with prices and a total, as a list (cards on hover) or as pictures. Commander, Companion, Sideboard and
  Maybeboard are understood.
- **Admin → Plugins → Magic: The Gathering**: search Scryfall (its own syntax works) and copy `[[…]]` for any card.

Settings: hover pictures on/off, `[[…]]` on/off, prices (US dollars, euros, MTGO tickets, none), and which printing
to show when none is named (Scryfall's usual one without crossovers, Scryfall's usual one, the first printing, the
cheapest).

Everything Scryfall says is cached for a day (searches for an hour), so a page asks Scryfall at most once a day per
card, and prices are at most a day old. Card data and pictures © Wizards of the Coast, served by Scryfall.

The server needs to reach `api.scryfall.com`; visitors' browsers load pictures from `cards.scryfall.io` and mana
symbols from `svgs.scryfall.io`.

## Developing

The code: `plugin.json` (the plugin's name and its PHP), `src/MagicCards.php` (everything it registers), `src/Scryfall.php`
(the API client), `src/Decklist.php` and `src/CardLinks.php`, `components/` (the card and the decklist), `admin/` (the
search page), `assets/` (hover pictures, the editor button, styles). xepress's [plugin guide](https://github.com/acidtumbleweed/xepress/blob/main/docs/PLUGINS.md)
explains each part.

The tests use xepress's own test harness, so they run inside an xepress checkout (after `composer install` there):

```bash
php tests/run.php /path/to/xepress
```

They install this folder as a `.zip`, the way an owner would, and replace Scryfall with a fake, so they run offline.
Keep to the files a plugin `.zip` may hold (PHP, templates, assets, JSON, Markdown; no hidden files or shell scripts),
so that GitHub's Download ZIP stays installable.

## Licence

MIT, see [LICENSE](LICENSE). Card data and pictures © Wizards of the Coast, served by Scryfall; this plugin is not
produced or endorsed by either.
