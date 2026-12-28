# CreatorFlow

[Français](README.fr.md) · [Studio](https://ghaaani.github.io/creatorflow/) · [Run locally](#run-the-studio) · [Design decisions](#design-decisions)

A small shop needs the same offer in a square post and a vertical story. CreatorFlow turns one product photo, a price and a few words into both. Change languages without losing your own copy. Review the artwork, save a local draft and export the PNG.

![CreatorFlow with an amber fragrance campaign, sample photos and design controls](docs/preview.webp)

## Built with

- **Languages:** JavaScript, HTML and CSS for the studio, PHP, Blade and Sass for the prototype
- **Studio:** ES modules, Canvas, IndexedDB, Clipboard, Web Share and the native `<dialog>`
- **Prototype:** Laravel 13, PHP 8.3, SQLite, Bootstrap 5, Vite 8 and PostCSS
- **Testing and hosting:** PHPUnit, Node tests and GitHub Pages
- **Skills shown:** visual design, three languages with right-to-left layout, image rendering, local-first storage

## Try a campaign in one minute

1. Choose **Amber** or upload a JPEG, PNG or WebP up to 10 MB. Photos are decoded locally. Personal uploads are resized to a maximum side of 2,000 pixels.
2. Type your brand and headline, set a price such as `249,50` or leave it blank, and select a color. The studio takes on the color you choose. **Keep brand across products** retains the brand, currency, color and call to action when switching samples.
3. Compare **Maison**, **Cover** and **Gallery**. Move the focus slider if cropping hides the subject. Switch between portrait, square and story, or choose **All three** to see them side by side. The small previews show your own campaign in every size and layout.
4. Edit the caption, copy it, save your draft and export one image or **All 3 sizes** at once. Where the browser can share files, **Share** sends the picture with its caption to another app. Open **Drafts** after reloading to continue. The editor keeps up to 32 undo steps in memory.

The demo includes English, French and Arabic with right-to-left layout. Samples follow the language selector. Custom writing is preserved. Captions use three editable local templates. No external AI calls, billing, social posting or real account sign-in are enabled.

## Run the studio

From the repository root, start a static server with Python 3.

```sh
python -m http.server 8000 --directory docs
```

Open [localhost](http://localhost:8000/). Add `?lang=fr` or `?lang=ar` to set the initial interface. Serving over HTTP is necessary for JavaScript modules. The studio runs without install keys, npm or a backend. Publish only the `docs` directory on GitHub Pages.

## What's inside

| Location | Responsibility |
| --- | --- |
| `docs/studio.js` | Editor state, undo history, localization, file import, IndexedDB snapshots and PNG download |
| `docs/campaign.js` | Eight product examples and a single Canvas renderer shared by thumbnails and high-resolution exports |
| `docs/brand.js`, `docs/money.js` | Contrast and price helpers adapted from the original prototype |
| `app/Support/Demo`, `resources`, `routes` | Laravel product catalog, campaign wizard, business identity and prototype screens |
| `scripts/studio.mjs` | Copies the same static editor into Laravel's public directory during the build |

**Formats** include 1080 × 1080, 1080 × 1350 and 1080 × 1920. The preview uses the export canvas directly. The fonts ship with the studio, so an export looks the same on every device. Long headlines move to two lines. Review long text before printing or posting.

## Run the full Laravel prototype

Use a development environment with PHP 8.3+, Composer 2, SQLite, Node 22.12+ and npm. The commands below assume a fresh checkout in a POSIX shell. On Windows use PowerShell equivalents for copying and creating files. Never overwrite a configured environment.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
npm ci
npm run build
php scripts/doctor.php
php artisan serve
```

Use a **fresh local SQLite database**. Confirm `DB_CONNECTION=sqlite` in your local environment. Visit the homepage and choose **Open studio**. The earlier wizard uses session storage and its own examples. Studio drafts are independent of those examples.

## Tests and troubleshooting

```sh
npm run test:studio
npm run build
php artisan test
```

The studio tests run with Node alone. The PHP suite requires the full setup above. For the end-to-end review, change a sample, save it, refresh, open the saved item, switch to Arabic and export all three sizes. Check text, photo crop and actual PNG dimensions. Try a negative price and verify export is blocked. If storage is restricted, export the artwork before closing the tab. Clearing site data removes local drafts.

## Design decisions

- [Adobe Express](https://www.adobe.com/express/create/brand-kit) inspired the reusable brand settings. One switch carries the visual identity to a second product.
- [Buffer](https://buffer.com/templates) inspired editable writing templates. Captions remain separate from the artwork so a shop can change the message without rebuilding a design.
- [Canva](https://www.canva.com/magic-design/) inspired the comparison of alternative layouts. Here the choice is deterministic and all three compositions use the same data.

## Privacy and scope

The public editor does not upload your photo or draft. Anyone with access to the same browser profile can open its drafts. Use fictional or licensed content and avoid sensitive information on shared devices. The Laravel branch of the product uses prototype accounts, validation routes and mock subscription screens. It must not be used to collect real credentials or handle payments. External services, cross-device sync and production authentication remain future work.

Sample photos come from the original CreatorFlow demo collection. See [image credits](docs/images/README.md). The public release omits private local configuration, historical screenshots, database files and the development archive.
