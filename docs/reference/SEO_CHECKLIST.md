# SEO and launch checklist

## Built in (verify, don't rebuild)
- Fully server-rendered HTML, one `<h1>` per page (a test enforces it), semantic landmarks (`header`, `nav`, `main`, `footer`), skip link, descriptive link text.
- Unique `<title>` and meta description per page (edit in Admin), canonical URL, Open Graph + Twitter cards, per-page `noindex` toggle.
- JSON-LD: `TravelAgency` (all pages), `BreadcrumbList`, `FAQPage` (tour type, destination and travel style pages when they have FAQs of their own, `/faqs` and packages with FAQs; the home page shows no FAQs so it has none), `TouristTrip` (packages; **no price Offer is emitted while a package is flagged Sample**), `Article` (guides).
- `/sitemap.xml` auto-generated (excludes drafts, noindex, thank-you, admin); `/robots.txt` blocks `/admin`, `/thank-you`, `/enquiry` and lists the sitemap. Filtered package listings (`?type=`/`?destination=`) are `noindex`.
- Images: WebP, `srcset`, width/height set (no layout shift), lazy below the fold, hero preloaded, alt text mandatory in admin. Fonts self-hosted, `font-display: swap`, preloaded. About 30 KB gzipped JS and 15 KB CSS (brotli) on public pages. reCAPTCHA loads only when a form is used.
- Security headers, HTTPS HSTS header when served over HTTPS, `.htaccess` compression and long caching for `/build`.

## Lighthouse on the LIVE preview site, mobile (2026-12-15, Lighthouse 12 via Edge headless, `https://woven-white-dolphin-64.hostingersite.com`)
The live host does answer Lighthouse now (the 403 noted below no longer happens): `CHROME_PATH="C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe" npx lighthouse <url> --form-factor=mobile --chrome-flags="--headless=new"`.

| Page | Perf | A11y | Best practices | SEO | FCP / LCP / TBT |
|---|---|---|---|---|---|
| `/` | 88-95 (typically 90-92) | 100 | 96 | 69* | 1.5-1.9 s / 2.0-2.6 s / 130-370 ms |
| `/packages/paris-to-the-chateaux-of-the-loire` | 96-99 | 100 | 96 | 69* | 1.2-1.6 s / 2.0-2.2 s / 80-150 ms |

\* The only failing SEO audit is `is-crawlable`: the preview sends `X-Robots-Tag: noindex, nofollow` on purpose (CLAUDE.md, Deploying). Without it SEO is 100. Best practices 96: `image-size-responsive` on the four 50px season icons of the quiz (the files are 100x100 now; the host CDN may still serve the old 64px copy for a while).

**Before (same day, first live run):** home 91 / 96 / 96 / 61, package 93 / 94 / 96 / 61.
**Fixed:** accessibility (package facts `<dl>` held a bare `<img>` and `<svg>`; slate lead text, gold article meta on blue and white text on the olive bar were under 4.5:1, so the olive token is now #747848, article meta uses `brand-gold-text`, the lead uses `ink-soft`), SEO link text ("More Info" -> "View Details" / "Explore {tour type}", "Read More" -> "Read Article"), the quiz season icons enlarged to 100px, package pages skip drawing off-screen sections (`content-visibility`), hidden carousels are no longer cloned on load.

**Home mobile is still often under 95 and is not solved.** It varies 88-95 from run to run. What is left is main-thread work (Alpine start 200-300 ms because `<body x-data>` makes it walk about 3,000 nodes, plus style/layout of the ~600 KB / 150 KB inline CSS page, at Lighthouse's 4x slowdown) and 450-600 ms server time on the shared host (about 350 ms of it is Laravel rendering the page; static files answer in 255 ms). Next steps if a steady 95 is needed: give Alpine small `x-data` scopes instead of the whole body, render the phone package cards or the desktop rows (not both), and cache the rendered package section.

## Lighthouse (Go France Tours, first run 2026-11-30, Lighthouse 12, Chrome headless)
**Nothing below 90.** Local copy behind `scripts/lighthouse-proxy.mjs`, seeded with the 37 Commons photos.

| Page | Size | Perf | A11y | Best practices | SEO | LCP |
|---|---|---|---|---|---|---|
| `/` | Mobile | 93 (80 on a cold first run) | 100 | 100** | 100 | 3.1 s |
| `/` | Desktop | 99 | 100 | 100** | 100 | 0.8 s |
| `/packages/isle-of-skye-and-west-highlands-self-drive` | Mobile | 99 | 100 | 100** | 100 | |
| `/packages/isle-of-skye-and-west-highlands-self-drive` | Desktop | 99 | 100 | 100** | 100 | |

** 96 through the proxy (CORS noise for assets linked to `APP_URL`), 100 when tested against `php artisan serve` directly. Home mobile LCP element is the hero sub-heading text; CLS 0.02 (quiz card). The Go Germany history of earlier runs and fixes is below for reference.

**How it was measured.** The live host (Hostinger CDN) answers Lighthouse with `403`, so the live site cannot be audited with it (use PageSpeed Insights or Chrome DevTools on the live site instead). The numbers above are from a local copy behind `scripts/lighthouse-proxy.mjs`, which serves `public/` files directly with brotli and the production cache headers (`php artisan serve` alone is single-threaded and uncompressed: it scored 77 and 86 on mobile purely because of that). Best practices reads 96 if you test through the proxy because assets are linked to `APP_URL` (:8000) and Chrome logs CORS errors; test `php artisan serve` directly for that category, or set `APP_URL=http://127.0.0.1:8001`.
```
php artisan serve                      # terminal 1
node scripts/lighthouse-proxy.mjs      # terminal 2 (project root)
npx lighthouse http://127.0.0.1:8001/ --preset=desktop --view      # or omit --preset for mobile
```
MySQL must be running (XAMPP) for the local copy to render. Run each mobile test a couple of times and ignore a first run straight after editing a Blade file (view recompile makes FCP spike to about 4.5 s).

**What was fixed (everything that scored under 90 or lost points):**
- Accessibility (home 96): the "Itineraries" and counter blocks were `<dl>`s with the `<dd>` before the `<dt>`. Now `<dt>` then `<dd>`, shown value-over-label with `flex-col-reverse`.
- SEO (home 92): 21 "More info" links had no descriptive text. They now read "Explore Self Drive" (tour types) and "View details" (packages).
- Header logo link: `aria-label` ("Go France Tours home") did not contain the visible text; it is now the plain brand name.
- Signature cards: image `sizes` match the new mobile carousel width.
- Package page: preload for the first gallery photo.
- Gotcha found on the way: do **not** put `sr-only` (absolutely positioned) text inside the home page carousels. It made Chrome report an off-screen card photo as the LCP element and the mobile score fell to 61-88. Use visible descriptive text or `aria-label` for names instead (but Lighthouse `link-text` only reads visible text).

**Not covered:** other pages (about, contact, guides, tour types) were not re-run this time; the 2026-11-11 results were 97-98 for `/contact` and 95-96 for `/packages`. The photos are served with 7-day cache headers (`/build` is immutable for a year); long-lived caching for `/storage` is a possible later gain.

## Before launch
- [ ] Replace every `[CONFIRM: ...]`, SAMPLE and PLACEHOLDER item (CONTENT_TO_CONFIRM.md).
- [ ] Real **reCAPTCHA keys** (domain registered), test keys removed.
- [ ] Legal company name confirmed (default "Go France Tours"; it appears in the consent text).
- [ ] Terms and Privacy **reviewed by a lawyer**; bump the terms version.
- [ ] Phone/email/address set; notification emails set and a real enquiry email received.
- [ ] GTM ID set; conversion fires once on `/thank-you` (Tag Assistant). GHL: `ghl:setup`, `ghl:test`, one live enquiry appears with UTMs.
- [ ] `APP_ENV=production`, `APP_DEBUG=false`, HTTPS forced, `www`/non-www redirect chosen, canonical host matches.
- [ ] Search Console: verify domain, submit `sitemap.xml`; check Coverage/Enhancements for structured data.
- [ ] Rich Results Test on `/faqs` (FAQ) and one package.
- [ ] Titles <= 60-70 chars, descriptions 120-160 chars, unique; share image set; favicon set.
- [ ] Every image has meaningful alt text; photo credits page still linked (CC BY).
- [ ] Mobile check at 360, 768, 1280: no horizontal scroll, tap targets, sticky header, modal, quiz.
- [ ] Keyboard-only pass through the quiz and forms (focus visible); contrast AA (palette is checked: tangerine is never used for small text on white).
- [ ] Google Ads: message match (H1/sub-heading edited per campaign in Admin > Pages > Home), click-to-call number shown, final URL with UTM suffix, auto-tagging on.
- [ ] 404 page, `/robots.txt`, `/sitemap.xml` open on the live domain.
- [ ] Cookie/consent banner needs for your target markets reviewed (US ads only is lighter; EU/UK visitors need more). Not built.
