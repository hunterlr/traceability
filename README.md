# Traceability · 产品溯源系统

> Batch-generate tamper-evident QR codes for physical products, then let a customer scan one and
> see the product, the batch and whether that code was scanned before.
> PHP 8 + MySQL, no framework — a small hand-rolled MVC with a Vue 3 admin SPA.

<p align="center">
  <img src="screenshots/02-dashboard.png" width="49%">
  <img src="screenshots/04-qrcodes.png" width="49%">
</p>
<p align="center">
  <img src="screenshots/01-login.png" width="32%">
  <img src="screenshots/03-products.png" width="32%">
  <img src="screenshots/05-scan.png" width="24%">
</p>

## Why it exists

A small producer — tea, oil, honey — has no way to prove that the jar in a customer's hand came
from them and not from a repacker. Sticking on a QR code is easy; making a *counterfeit-resistant*
code is not. If codes are sequential (`000001`, `000002`) anyone can print the next thousand. If
they are random but unchecked, a typo returns "product not found" and the customer assumes the
product is fake.

This system generates codes in batches, where every code carries a checksum derived from a
server-side secret. A mistyped or invented code fails the checksum before it ever reaches the
database, and the customer sees "invalid code" rather than "not found".

## What it does

| Area | Behaviour |
|---|---|
| Products | Create products with spec, category and description; the code batch hangs off a product |
| Batch generation | Pick a product, a batch number and a quantity; the server generates unique codes and renders a QR PNG for each |
| Code format | `TR` + `YYMMDD` + 6 random characters + 4 checksum characters, e.g. `TR261205-AZHJSX-22d5` |
| Integrity | The checksum is an HMAC-style digest over the prefix with a server secret; `validateCode()` rejects anything that does not match |
| Duplicates | Codes are generated against an in-memory set and a unique index, so a batch cannot contain a collision |
| Output | Download the batch as ZIP of PNGs, or export the code list as CSV |
| Consumer scan | First scan is flagged as authentic; repeat scans show how many times the code has been seen |
| Records | Every scan is stored with code, product and timestamp; the dashboard charts them |
| Access control | Roles with granular permissions (`products:create`, `qrcodes:export`, …), plus an operation log |

## Screenshots

Dashboard, batch list and the consumer result page are above. The batch list is where the work
happens: **批量生成二维码 / 下载ZIP / 导出CSV**, one row per batch.

## Structure

```
public/            document root
  admin/           Vue 3 + Element Plus SPA (login, dashboard, products, batches, users, settings)
  scan/            consumer page: reads the code from the URL fragment, calls the scan API
  api/index.php    route table — /api/auth, /api/products, /api/qrcodes, /api/scan, /api/settings
app/
  Core/            Router, Database (PDO), Request, Response, Auth (session based)
  Controller/      thin controllers, one per resource
  Service/         QrcodeService (generation, checksum, PNG), ScanService, OperationLog
  Repository/      one repository per table, no ORM
database/init.sql  schema + default admin + role permissions
config/            app + database config, both read from environment variables
```

QR rendering uses `endroid/qr-code`; everything else is hand-written. There is no framework
because the whole application is nine tables and a handful of endpoints — a framework would have
been more code than the app.

## Running it

```bash
composer install                          # endroid/qr-code is the only dependency
mysql -u root -p < database/init.sql      # creates database `traceability`

export DB_HOST=127.0.0.1 DB_PORT=3306 DB_NAME=traceability DB_USER=root
export DB_PASSWORD=... CODE_SECRET_KEY=...   # any long random string
php -S 127.0.0.1:8080 -t public
```

Open `http://127.0.0.1:8080/admin/`. The seed creates `admin` with the password `password` —
**change it immediately** (`/api/auth/change-password`), and set `CODE_SECRET_KEY` before the
first batch, because codes generated under one secret do not validate under another.

Consumer page: `http://127.0.0.1:8080/scan/index.html#<code>`.

## Notes

- **The secret matters.** `CODE_SECRET_KEY` is what makes a code unforgeable; rotating it
  invalidates every code already printed.
- **Codes are printed once.** The QR PNG is rendered at generation time and stored per batch, so
  re-downloading a batch is cheap and does not regenerate codes.
- **First scan is the signal.** `scan_count = 1` means this code has been seen exactly once; a
  jump to 5 on a sealed jar is the counterfeit signal the whole system exists to produce.