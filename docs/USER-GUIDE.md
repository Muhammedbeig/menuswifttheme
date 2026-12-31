# How to run your menu website

No code needed. Everything is in the WordPress admin.

## Set up a new website
1. **Appearance → Themes → Add New Theme → Upload Theme.** Choose `menuswift.zip`, install and activate it.
2. Open **Menu Website → Start here**.
3. Press **Create example website** for a complete example, or skip it on a site that already has pages.
4. Follow the steps on that screen.

## Change a price
**Menu Items → Quick price list.** Change the number, press **Save prices**. Every card and table on the site updates.

## Add or edit a dish
**Menu Items → Add item.** Type the name, price, calories and description. Choose the photo and category on the right. Sizes, combos and nutrition are optional.
- Type only the number for prices. The currency sign is added for you.
- **Order** (box on the right) decides the position. 1 comes first.
- The **Details** button appears by itself when a dish has nutrition, ingredients or allergens.

## Add many dishes at once
**Menu Items → Import and export.** Download the example file, fill it in with Excel or Google Sheets, save as CSV and import it. Importing the same dish again updates it.

## Categories
**Menu Items → Menu Categories.** Each category can have an icon, a photo, a position and its own page.

## Edit a page
**Pages → choose a page.** Click any text and type. Press **+** to add something. Under **Menu website** you find:

| Block | What it does |
|---|---|
| Top of page (hero) | Main heading, search box and big photo |
| Section | A band with its own background colour |
| Menu items | Dishes as cards, a compact list or a price table. A price table can show a title row for each category |
| Category tiles | Links to your categories: icons, photos or simple tabs |
| Menu search box | Visitors type a dish and see the price |
| Questions and answers | Questions that open when pressed |
| Contact form | Visitors write to you |
| Meal calculator | Visitors put dishes together and see price, calories and nutrition. It uses the nutrition facts of your menu items |
| Group order calculator | Visitors enter the number of guests and see packages and the cost per person. You type one package per line |
| Updated date | Shows when the page was last changed |
| Ad | Shows one of your ad codes |

For a ready-made page: **Pages → Add New Page** and pick a layout, or press **+ → Patterns → Menu website**.

**Boxes next to each other:** add **Columns**, click one column and choose **White box** or **Box with frame** under Styles.

**Jump to a part of a page:** click the section, open **Advanced** and type a short name such as `questions` in the anchor field. A link to `#questions` then jumps there.

**Prices inside a sentence:** write `{price: Cheeseburger}`, or `{price: Fries, Large}` for one size. Visitors see the current price.

## Contact form
Edit a page, press **+** and add **Contact form**. On the right you can type topics to choose from, the button text and the text after sending.
- Every message is sent to your email and also kept under **Messages** in the admin.
- **Customize → Menu website → Contact form** sets the email address. Empty means the address in **Settings → General**. Visitors never see it.
- After adding the form, send yourself a message. If it is under **Messages** but not in your inbox, look in the spam folder first. Then ask your host how the website should send email.
- Messages stay until you delete them.

## Let an AI build or update the site
1. **Menu Website → Connect AI → Turn on.**
2. Press **Copy** and paste the message into Claude Code. Write what you want at the end, for example: *Build my menu website from the design in my Downloads folder.*
3. Come back to **Connect AI**. New and changed pages wait there. Press **Look**, then **Put live**.

- Dishes, prices, photos, design, settings and links change at once. Only pages wait for you.
- Everything the AI makes can be edited by you like any other page.
- The same screen shows what was changed, brings back the earlier look, and lists pages that are hard to edit.
- The key is like a password. Lost it or shared it by mistake? Press **Make a new key**. Finished? Press **Turn off**.

## Change the look
**Appearance → Customize → Menu website.** You see every change before you publish it.

| Part | What you can change |
|---|---|
| Ready-made designs | The whole look at once |
| Colours | Nine colours |
| Fonts | Headings, text, prices, thickness, size |
| Cards, photos and buttons | Whole photo or filled box, corners, outlines, shadow, price style, page width |
| Header | Layout, background, short name next to the logo, search box, button, stay visible while scrolling |
| Footer | Background, texts and the round button back to the top |
| Prices and language | Currency, 5.99 or 5,99, language of buttons, full menu page |
| Contact form | Email address for messages |
| Your own words | Replace any standard word |
| Ads and code | AdSense and Analytics code, ad positions |

Logo and site name: **Customize → Site Identity**. Links: **Customize → Menus** (top, footer and phone bar).

**If photos are cut off:** Customize → Menu website → Cards, photos and buttons → Photos → **Show whole photo**.

## Copy a look to another website
**Menu Website → Designs → Download design file.** On the other website, add that file on the same screen.

## Ads
Paste the AdSense code under **Ads and code → Code for every page**. For your own ad boxes, paste the code in Ad code 1, 2 or 3 and choose the position. Ads load as soon as a visitor arrives.

## Update the theme
**Appearance → Themes → Add New Theme → Upload Theme.** Choose the new `menuswift.zip` and press **Replace installed with uploaded**. Your content and settings stay.

## For designers: Tailwind
Tailwind classes work in the **Additional CSS class(es)** field of any block and in the **Custom HTML** block. They are turned into finished styles when you save the page. Colours such as `bg-primary`, `text-muted` and `bg-soft` follow the site's design.
