# Pravah

Foreign investment flowing into India. *Pravah* (प्रवाह) means flow.

A dashboard of foreign company deals in India over the last 90 days, with filters, a live map, news headlines and official government figures.

## Run it on your computer

1. Copy `config.sample.php` to `config.php` and set your own setup code.
2. Run `php -S localhost:8000` in this folder.
3. Open http://localhost:8000

Needs PHP 8 with the curl and mbstring extensions. There is no build step.

## Put it on a website

1. Upload everything except `.git` and `private`.
2. Open `admin.php`, enter the setup code and choose a password. Set your alert rules there.
3. Add an hourly cron job: `0 * * * * php /path/to/cron.php`. It acts only at the two times set on the admin page.

The folder must be writable, so the app can create `private` for its saved data.

## Files

| File | What it does |
|---|---|
| `index.html` | The dashboard |
| `data.js` | Deals checked by hand, and the official figures |
| `map.js` | Map dots, made from Natural Earth (public domain) |
| `lib.php` | Reads the news feeds, picks out deals, sends alerts |
| `refresh.php`, `deals.php` | Used by the dashboard to get the latest news and deals |
| `admin.php` | Private page for alerts and rules |
| `cron.php` | The scheduled check |

## Add or correct a deal

Copy a line in `data.js`, edit it, and change `ASOF` to today's date.

## Please note

Deal amounts are announced plans, not money received. Deals marked "Headline" are added automatically and not yet checked. This is not every deal.
