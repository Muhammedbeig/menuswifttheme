# Turn a design into a website

Use this when a new template arrives, for example a Google Stitch zip.

**Quickest way:** connect Claude to the website under Menu Website → Connect AI and give it the design. It follows `menuswift/ai/guide.md` and does the steps below for you. By hand:

## 1. Find the look
Read these from the template (`code.html`, `DESIGN.md` or the screenshot):
- colours: main, second, page, card, soft section, dark section, text, light text, lines
- fonts: headings, text, prices
- corners, card outline or shadow, button shape, price style
- header and footer layout and background

## 2. Make the design file
Two ways:
- **In WordPress:** set everything in Customize → Menu website, then Menu Website → Designs → Download design file.
- **As a file:** copy `menuswift/designs/drive-in.json`, change the values, and add it under Menu Website → Designs. Put it in `menuswift/designs/` only if every site should have it.

Allowed values are in `msw_choices()` and `msw_fonts()` in `menuswift/inc/options.php`. Unknown values are ignored.

Use neutral design names. Do not put brand names, brand logos or brand photos into the theme.

### Stitch colour names

| Stitch | Design file |
|---|---|
| `primary` | `color_primary` |
| `secondary` or `tertiary` | `color_accent` |
| `background`, `surface` | `color_bg` |
| `surface-container-lowest` | `color_card` |
| `surface-container-low` or `surface-container` | `color_soft` |
| `inverse-surface` | `color_dark` |
| `on-surface` | `color_text` |
| `on-surface-variant` | `color_muted` |
| `outline-variant` | `color_border` |

## 3. Rebuild the sections with blocks

| In the template | In the theme |
|---|---|
| Hero with photo, centered or in a box | Top of page (hero) |
| Category tiles | Category tiles, with icons or photos |
| Item cards with filter buttons, sort or search | Menu items (cards) + Menu search box |
| Deals or bundles | Menu items → Chosen items, inside a Section |
| Price matrix with sizes | Menu items → Price table. Sizes become columns |
| Coloured banner | Section with Main colour or Dark |
| Questions | Questions and answers |
| Text and other tables | Normal Heading, Paragraph, Table and Columns blocks |

Item data always goes into Menu Items (use the CSV import), never into page text.

## 4. Something special that no block covers
Use a Custom HTML block with Tailwind classes. Stitch colour names such as `bg-surface-container-low` or `text-light-primary` already follow the site's colours. Limits:
- Only for decoration or one-off sections: its text is harder to edit for the site owner.
- No scripts from the template, no `cdn.tailwindcss.com`, no icon font.
- If two or more sites need the same thing, build it into the theme as a block or setting.

## 5. A new font
Add `name-latin.woff2` and `name-latin-ext.woff2` (variable font, from Fontsource, open licence) to `menuswift/assets/fonts/` and one line to `msw_fonts()`.
