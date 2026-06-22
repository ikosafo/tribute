# Eternal — Premium Tribute & Funeral Memorial

A one-page memorial site with a full admin panel, Paystack donations, and a scannable QR code. Built with **PHP + MySQL** (no frameworks, no Composer needed).

---

## 1. Install on WAMP (Windows)

1. Copy the whole `tribute` folder into your WAMP web root:
   ```
   C:\wamp64\www\tribute
   ```
2. Start WAMP (the tray icon should be **green**).

## 2. Create the database

1. Open phpMyAdmin: <http://localhost/phpmyadmin>
2. Click the **Import** tab.
3. Choose the file `database.sql` (in this folder) and click **Go**.
   - This creates the database `tribute_db` with all tables and demo content.

## 3. Connect the app to MySQL

Open `config/config.php` and confirm the credentials match your WAMP setup (defaults below usually work):

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'tribute_db');
define('DB_USER', 'root');   // default WAMP user
define('DB_PASS', '');       // default WAMP password is empty
```

## 4. Open the site

- **Public memorial:** <http://localhost/tribute/>
- **Admin panel:** <http://localhost/tribute/admin/login.php>

**Default login**
```
Username: admin
Password: admin123
```
> Change this immediately: log in → **Profile & Story** → *Change Password* at the bottom.

---

## 5. Connect Paystack (payments)

1. Create a free account at <https://paystack.com> and get your API keys
   (Dashboard → **Settings → API Keys & Webhooks**).
2. In the admin panel go to **Profile & Story → Paystack Keys** and paste:
   - **Public key** — starts with `pk_test_…` or `pk_live_…`
   - **Secret key** — starts with `sk_test_…` or `sk_live_…`
3. Also set **Public site URL** to the address people will use (this is what the QR code points to). For local testing leave it as `http://localhost/tribute/`.
4. Save. Donations now work end-to-end:
   - Visitor pays through the Paystack popup →
   - `verify_payment.php` confirms the transaction with your secret key →
   - the gift is recorded and the progress bar updates.

> **Test mode:** use Paystack test keys and the test card `4084 0840 8408 4081`, any future expiry, CVV `408`, OTP `123456`.

---

## 6. The QR code

The QR code on the donation section is generated automatically from your **Public site URL** (set in admin). Anyone who scans it lands on the memorial page where they can read about your loved one and donate. There's also a **Download QR** button to print it for the funeral programme.

---

## 7. Managing content (the "Keystatic-style" admin)

| Page | What you can edit |
|------|-------------------|
| **Overview** | Totals, recent donations, pending tributes |
| **Profile & Story** | Name, dates, portrait photo, epitaph, obituary, service details, donation text, currency, goal, Paystack keys, contact, password |
| **Life Timeline** | Add / edit / delete life milestones (with optional images) |
| **Photo Gallery** | Bulk-upload photos, add captions, reorder, delete |
| **Tributes** | Approve, hide, or delete visitor condolence messages |
| **Donations** | View every contribution, export to CSV |

---

## 8. Going live (production)

- Set `define('DEBUG', false);` in `config/config.php`.
- **Delete `generate_hash.php`** from the server.
- Use your **live** Paystack keys and your real domain as the Public site URL.
- Make sure the `assets/uploads/` folders are writable by the server.

---

## File structure

```
tribute/
├── index.php              ← public one-page memorial
├── submit_tribute.php     ← handles condolence submissions
├── verify_payment.php     ← server-side Paystack verification
├── generate_hash.php      ← password utility (delete after use)
├── database.sql           ← import this first
├── config/config.php      ← DB credentials
├── includes/functions.php ← helpers
├── assets/
│   ├── css/style.css      ← public styles
│   ├── js/main.js         ← QR, lightbox, Paystack
│   └── uploads/           ← portrait, gallery, timeline images
└── admin/
    ├── login.php  logout.php
    ├── dashboard.php  settings.php  timeline.php
    ├── gallery.php  tributes.php  donations.php
    ├── includes/  (shared header/footer)
    └── assets/admin.css
```

---

Made with care. May it bring comfort. 🕯️
