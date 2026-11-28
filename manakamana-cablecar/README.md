# Manakamana Cable Car — Ticketing System

Laravel 13 / PHP 8.3 system for counter ticket sales, QR boarding passes and gate validation at the
Kurintar (base) and Manakamana (top) stations.

## Features

| Area | What it does |
|---|---|
| **Counter sales** | Fast sale screen: trip type (round trip / one-way up / one-way down), per-category passenger steppers, live VAT-inclusive totals, cash change calculator, Cash / Fonepay / eSewa / Khalti / Card (transaction ID required for non-cash). |
| **Tickets** | One QR ticket per passenger, printed on an 80 mm thermal roll. QR = `https://<host>/v/MCC1-<CODE>-<HMAC>`; it is signed with `APP_KEY`, so forged codes are rejected without a DB lookup. |
| **Gate validation** | Works with USB/Bluetooth scanners (keyboard wedge), a phone/tablet camera (bundled `html5-qrcode`, works offline), or a typed code. Base gate = uphill leg, top gate = downhill leg. Each leg can be used once, the row is locked so a ticket can't pass two gates at once, and every scan is logged. Green/red screen + beep + vibration. |
| **Public verify page** | Passengers can scan their own QR and see its status. Read-only, no personal data. |
| **Fares** | Ticket categories (Nepali, SAARC, Foreign, Student, Senior, Differently abled…) with a fare history: fares are scheduled with an `effective_from` date and never edited in place, so old receipts stay correct. |
| **Cancellations** | Managers/admins can cancel unused bookings; counter staff can cancel their own within 15 min (configurable). Not allowed once any ticket has been scanned. |
| **Reports** | Sales by payment method, category, staff (cash-up), day; VAT split; cancellations; gate scan stats. CSV export is streamed and guarded against formula injection. |
| **Security** | Role-based access (admin / manager / counter / gatekeeper), gatekeepers pinned to their station, login throttling, audit log, deactivated users logged out immediately, strict CSP (no inline JS), security headers, money stored as integer paisa. |

## Roles

| Role | Sell | Scan | Reports | Fares / Users / Audit |
|---|:-:|:-:|:-:|:-:|
| Admin | ✔ | ✔ | ✔ | ✔ |
| Manager | ✔ | ✔ | ✔ | |
| Counter | ✔ (own bookings) | | | |
| Gatekeeper | | ✔ (assigned station only) | | |

## Gate rules

| Check | Result |
|---|---|
| QR signature invalid | `invalid_signature` |
| Code not in DB | `not_found` |
| Booking cancelled | `cancelled` |
| Trip type doesn't include this direction (e.g. *Up only* scanned at top) | `wrong_direction` |
| Leg already used | `already_used` |
| First leg not on travel date / return leg after `CABLECAR_RETURN_GRACE_DAYS` | `wrong_date` |
| Otherwise | `accepted` → leg marked used, ticket becomes `partially_used` or `used` |

## Data model

```
users ─┬─< bookings ─┬─< booking_items ─< tickets ─< ticket_scans
       │             └───────────────────────┘
ticket_categories ─< fares            audit_logs (polymorphic)
booking_sequences (gap-free daily booking numbers MCC-YYMMDD-NNNNN)
```

All amounts are `unsigned int/bigint` paisa. Bookings snapshot the fare, the category name and the VAT rate,
so changing a fare later never changes past receipts or reports.

## Local setup

```bash
cd manakamana-cablecar
composer install
cp .env.example .env            # set DB_* (or DB_CONNECTION=sqlite for a quick try)
php artisan key:generate
php artisan migrate --seed       # prints the admin password; APP_ENV=local also creates demo staff
php artisan serve
```

Demo staff created when `APP_ENV=local`: `manager`, `counter1` (base), `counter2` (top), `gate1` (base),
`gate2` (top), all with password `password`.

> **The seeded fares are samples.** Enter the operator's approved tariff under **Admin → Fares** before going live.

## Tests

```bash
php artisan test          # 46 feature/unit tests: sales, VAT, sequences, cancellation, gate rules, roles, reports
vendor/bin/pint --test
```

## Deployment

### Docker (VPS)

```bash
cp .env.example .env   # APP_ENV=production, APP_DEBUG=false, APP_URL=https://..., DB_PASSWORD, SESSION_SECURE_COOKIE=true
php artisan key:generate --show   # put it in APP_KEY
docker compose up -d --build
docker compose exec app php artisan db:seed --force   # once: creates admin + categories
```

The app listens on port `8082`. Put it behind HTTPS (Caddy/nginx/Cloudflare) and set `TRUSTED_PROXIES`. **Phone
cameras on the gate page only work over HTTPS** (browser rule); USB scanners work either way.

### cPanel / shared hosting

1. Upload the project outside `public_html`, point the domain's document root at `manakamana-cablecar/public`
   (or symlink `public_html` → `public`).
2. Use **PHP 8.3** with `pdo_mysql`, `intl`, `mbstring`, `openssl`.
3. Create a MySQL database + user, fill in `.env`, then over SSH:
   `composer install --no-dev -o && php artisan key:generate && php artisan migrate --force && php artisan db:seed --force`
4. `php artisan config:cache route:cache view:cache`
5. Turn on AutoSSL and set `SESSION_SECURE_COOKIE=true`.

### Production checklist

- `APP_DEBUG=false`, HTTPS only, `SESSION_SECURE_COOKIE=true`
- **Back up `APP_KEY`.** It signs every printed QR; if you rotate it, every issued ticket becomes invalid.
- Nightly `mysqldump` backups (bookings are fiscal records)
- Change the seeded admin password; one account per staff member (the audit trail depends on it)
- Thermal printer: set the browser's paper size to 80 mm with zero margins; Chrome kiosk mode with `--kiosk-printing` skips the dialog

## Roadmap (not yet built)

- Online booking with eSewa/Khalti/Fonepay payment-gateway callbacks (the `BookingService` is already channel-agnostic)
- IRD-compliant e-billing (CBMS) sync of sales invoices
- Offline-capable gate (PWA + signed day manifest) for network outages
- Day-end cash closing with denomination count and supervisor sign-off
- Group/agent accounts with credit settlement
