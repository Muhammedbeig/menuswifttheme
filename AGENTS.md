# MenuSwift theme: project rules

Native WordPress theme for restaurant menu and price websites. One theme, 50–60 sites, each with its own design. **Read this file before any change.**

- `menuswift/`: the theme itself. Only this folder is installed on websites.
- `src/`: sources for CSS and JavaScript. `node build.mjs` turns them into `menuswift/assets/`.
- `docs/`: guides. `USER-GUIDE.md` is for the person running a site, `NEW-DESIGN.md` for turning a design into a site.
- `tests/`: speed, scroll and AI connection tests.

**Building or updating a website with this theme, not the theme itself?** Then stop here and read `menuswift/AGENTS.md` and `menuswift/ai/guide.md`: connect through Menu Website → Connect AI and change no files.

## The goal
1. A person with no technical knowledge can run a whole site from the WordPress admin. No code, no page builder.
2. Pages stay fast with 400 menu items on a cheap phone.
3. Every site can look different without changing theme code.

## Rules that must never be broken

### Easy to use
- Every text, price, photo, colour and font a visitor sees can be changed in the WordPress admin. Nothing visible is hard-coded in a template.
- Admin wording is plain English. No words like "slug", "hook", "class" or "shortcode" in the main screens.
- Use WordPress's own screens: Customize, the block editor, Menus, Media Library. No separate page builder, no Elementor, no paid plugin needed.
- Menu item data lives in **Menu Items** only. Never type prices into page text when a menu block can show them.

### Fast
- No jQuery, no icon fonts, no Google Fonts requests, no CSS or JavaScript framework on the public site.
- Limits for the theme's own files: CSS 45 KB, JavaScript 10 KB (uncompressed). `node build.mjs` fails above them.
- A menu card uses at most 22 HTML elements, with details for the popup stored as data, not as hidden HTML.
- Tailwind is compiled in the admin when a page is saved. Never load the Tailwind script (`cdn.tailwindcss.com`) on the public site.

### No white screen while scrolling
- Behind every page is `.msw-back`: light card shapes that visitors see for a moment when a slow phone cannot draw fast enough. Backgrounds of tall parts (`#content`, sections) must stay `linear-gradient(colour 0 0)`. A plain background colour hides the shapes and brings the white screen back.
- Menus with more than 24 cards get `msw-long` from `inc/blocks.php`. On phones their section then has no background at all, and each card covers its own surroundings (end of `src/theme.css`). Do not give such a section, `#content` or a wrapper around the cards a background on phones: Chrome paints it before the cards, and that is the white screen. Run the phone scroll test at least three times, because one good run can be luck. Tables with more than 24 rows get `msw-tall` for the same reason: no background on the box, one on every row. The test page needs both 400 cards and a table with 400 rows.
- No `text-wrap: pretty` or `balance` on card or paragraph text: with 400 items it slows the first layout.
- No `content-visibility` on cards or sections: they were drawn too late and showed up empty.
- Never write styles or classes on `<html>` or `<body>` from a scroll or resize handler: it recalculates the whole page.
- No `backdrop-filter` or large blurs, and no scroll-triggered fade-in animations.
- Do not delay scripts or ads until the first touch or scroll.
- Photos always have width and height, so nothing jumps.
- Test scrolling with real wheel or touch input (`tests/scroll.cjs`). `window.scrollTo` in a script never shows the problem.

### Contact form (`inc/form.php`)
- It must work without JavaScript and on pages that come from a cache for days, so it has no nonce. The hidden field and the hourly limits stop floods.
- Save the message first, then send the email. The owner's email address never appears on a page.

### Photos
- "Show whole photo" must never crop. Cropping only happens when the site owner picks "Fill the box".

### Ads
- Ads load on arrival. Ad boxes reserve space so the page does not jump.
- Ad code is entered in Customize → Ads and code, never in theme files.

### Safe
- Escape on output, sanitise on input, check permission and nonce on every save.
- Ad and header code can only be saved by users with `unfiltered_html`.
- No passwords, keys or logins in this project, including these files.
- Never delete or overwrite a site owner's content. Starter content only adds, and only once.

### AI connection (`inc/connect.php`, `inc/ai-tools.php`, `inc/ai-blocks.php`, `ai/`)
- Off until the owner turns it on. The key is stored only as a hash, works only on the theme's own two addresses, and never opens the rest of WordPress.
- An AI can only make what the owner can edit: pages are lists of known blocks (`ai/blocks.json`), turned into normal WordPress blocks. Never add a way to send raw HTML, CSS, scripts, ad code or files other than photos.
- Pages wait for the owner. Nothing may put a page live or delete something for good through the connection.
- Reading a page and sending it back must not lose anything. What the list cannot describe is returned as `other` and kept unchanged.
- Error texts say what to do instead. The AI sees nothing else.
- A new block or block setting also needs: a field in `ai/blocks.json`, a `make_…` and a read case in `inc/ai-blocks.php`, and a line in `ai/guide.md`.
- `ai/` and the theme's own `AGENTS.md` are readable by anyone on the internet: no private information in them.

## How things are named
- PHP functions, options and blocks: `msw_` / `msw/`. CSS: `.msw-`. CSS variables: `--msw-`.
- Settings are stored in one theme mod, `msw`. Read them with `msw_opt( 'name' )`: the site's own value first, then the chosen design, then the default in `inc/options.php`.
- A new setting needs: a default in `inc/options.php`, a control in `inc/customizer.php`, and a line in `docs/USER-GUIDE.md`.
- A new design is one JSON file in `menuswift/designs/`. See `docs/NEW-DESIGN.md`. Do not add CSS for a single brand to the theme.

## Before releasing
1. `node build.mjs --zip`
2. Install the zip on a test WordPress and add the starter content.
3. Check at 390 px and 1366 px wide: header, hero, search, filters, popup, table, FAQ, footer.
4. Edit a price, a heading and a colour the way a site owner would, and check the public page.
5. Run `tests/scroll.cjs` on a page with 400 items: no fully white frames.
6. Run the AI connection test on a **local** test WordPress: `npx @wp-playground/cli server --login --port=9410 --mount-dir ./menuswift /wordpress/wp-content/themes/menuswift`, activate the theme, then `node tests/ai.mjs http://127.0.0.1:9410`. Then open one page made by it in the editor: no block may ask for repair.
7. Raise the version in `menuswift/style.css` and `package.json`, and add a line to `CHANGELOG.md`.

Do not publish, upload to a live site or change a live site without the owner's clear yes.
