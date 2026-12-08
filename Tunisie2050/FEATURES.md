# Taam Bledi – extra features (added on top of Tunisie2050)

Nothing existing was removed. Existing pages only gained translation hooks (`data-i18n` / `data-tr`), favorite hearts and the new header tools.

## What was added
| # | Feature | Where |
|---|---------|-------|
| 1 | Language switcher FR / AR / EN (RTL for Arabic, remembered in cookie + localStorage, AI explanation translated server-side) | header, `assets/js/taam-i18n.js`, `taam-strings.js`, `Model/ExplicationIA.php` |
| 2 | Quote of the day (20 original quotes, one per day) | home page, `taam-content.js` |
| 3 | Daily missions (3/day, points, badges, streak, daily bonus) | `?page=missions`, `taam-app.js` |
| 4 | Favorites (crops, regions/governorates) + "My favorites" | hearts everywhere, `?page=profil` |
| 5 | Seed-growing loader | `includes/loader*.php`, `features.css` |
| 6 | Interactive map, 24 governorates | `?page=carte` |
| 8 | Then · Now · 2050 comparison | `?page=comparer` |
| 9 | "Surprise me!" random crop | `?page=decouvrir` |
| 10 | Dark mode | header button |
| 11 | Smart search (Ctrl/Cmd+K or `/`; works across the 3 languages) | header |
| 12 | Notifications (missions, badges) | bell in header |
| 13 | Profile (points, level, badges, stats, favorites) | `?page=profil` |
| 14 | Progress bars (missions of the day, level) | home, missions, profile |
| 15 | Back to top | floating button |
| 16 | Feedback button → stored server-side → read in back-office | floating button, `?page=admin-feedback` |

## Where to edit content
* Crops, varieties, governorate profiles, quotes: `View/FrontOffice/assets/js/taam-content.js`
* Interface texts (3 languages): `View/FrontOffice/assets/js/taam-strings.js`
* DB text translations (region descriptions, crop names): phrasebook in `taam-i18n.js`
* "Then" assumption of the comparison page: constant `THEN` in `assets/js/pages/comparer.js`
* Crop photos: drop `<crop id>.jpg` in `View/FrontOffice/assets/img/crops/` (e.g. `olivier.jpg`), shown automatically

## Known limits (read before presenting)
* Points, badges, missions and favorites are stored **in the visitor's browser** (localStorage): this module has no visitor account. They do not follow the user across devices.
* The "endangered variety" statuses and the governorate profiles are editorial content, to be validated (INRAT / Banque Nationale de Gènes). They are not an official red list.
* "Then" in the comparison is an illustrative estimate (−0.9 °C, +7 % rain vs the reference year), not measured data.
* Map data: © OpenStreetMap contributors (ODbL), via "Map Tunisia" by Alaa Taieb – see `assets/data/README-data-licence.txt`.
* `Model/Store.php`: `feedback` was added to the files kept by "reset demo data", so suggestions are not wiped.
