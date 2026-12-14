# Content to confirm before launch

Nothing was invented as fact. Search the site and admin for `[CONFIRM` as well as working through this list.

## Keys and accounts (all in the admin, never in code)
| Item | Now | Where |
|---|---|---|
| Domain, hosting, `.deploy.env` | not set up; `APP_URL` is local | `.env`, `scripts/first-deploy.sh` |
| reCAPTCHA v2 keys for the new domain | Google public test keys | Admin > reCAPTCHA |
| GoHighLevel location and token | off | Admin > GoHighLevel (then "Create missing custom fields") |
| Google Sheet and Apps Script | off | Admin > Google Sheets |
| GTM container and Google Ads conversion (`enquiry_thank_you`) | none | Admin > Site settings |
| Notification email | none | Admin > Site settings |
| Admin login | `admin@gofrancetours.test`, password in local `.env`: replace on the live site | `.env` / Admin |
| Cookie consent for non-US visitors | not built | |

## Business details (Admin > Site settings)
- Legal company name used in the consent text and footer.
- Phone +1 978 951 2191, marketing@gofrancetours.com, Mullingar address: taken from the source.
- Social links: left blank (owner).
- The source also shows a 1800 number (1800 686 5645); not shown here (owner).
- Logo and favicon are the source's files (`public/images/france/`).

## Claims copied from the source (owner: keep as the website shows)
Check each is true before running ads:
- Review figures differ on the source: 182+ (home hero), 586+ (reviews band), 4.9/5, per-tour-type counts (24, 28, 25) and per-package review counts (110 to 140), booked figures. Admin > Site settings switches the rating lines off.
- "10,000+" travelers, "10 Years", counters 214 locations / 149 private tours / 12 advisors / 7 days support, "120 France Locations / 89 Private Tours / 15 Professional Guides".
- The "2026 autumn / reserve by April 20" offer: **that date has passed**. Update or remove it.
- Package "was / from" prices and discounts.
- "Fully protected", price and support promises on the landing pages.

## Reviews
- Published: Laura T., Robert K., Emily R. (owner: real).
- About 18 reviews shown on the landing pages are imported **switched off** (Admin > Testimonials). Publish only the real, permissioned ones.

## Legal
Terms and Privacy are the source's text with other-brand wording replaced. They and the consent text need legal review for this company; bump the terms version (`2026-12-france-draft-1`) when they change.

## Content gaps
- Team Facebook buttons: the source links all five to facebook.com/gonewzealandtourstravel (a New Zealand page). Copied as is; confirm the right address (Admin > Team).
- Team: five names and roles from the source, which has no bios or photos for them. Shaun Liszek and Maria O'Connor were left out.
- Destination and travel style pages have names but no descriptions, "highlight places" or FAQs (the source has none). Add them in the admin.
- Package destinations were matched from the itinerary text; most are Paris. Check them in Admin > Packages.
- Photos that are missing or broken on the source stay empty. Check `storage/logs` and the import output.
- Photo credits page says the photos come from gofrancetours.com: confirm the rights cover every photo, including any stock images.
- Partner list in the footer area includes Go Scottish Tours and other sister brands, as on the source.
- Footer bar uses dark text on olive (contrast), where the source uses white.