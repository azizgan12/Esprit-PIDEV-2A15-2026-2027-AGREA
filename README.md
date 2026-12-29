<div align="center">

<img src="assets/images/logo/AGREA.png" alt="AGREA logo" width="120">

# AGREA

**Grow smarter. Farm greener.**

A PHP web platform to manage farms, track tree types and connect an agricultural community.

![PHP](https://img.shields.io/badge/PHP-8.x-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB-4479A1?logo=mysql&logoColor=white)
![Architecture](https://img.shields.io/badge/architecture-MVC-38761D)

</div>

---

> 📋 **Tracker of everything completed: [DONE.md](DONE.md)** — 45 items with their commits, the checks that were run, and what is still open.

## Features

**For every user**
- Register with an account type (Farmer, Client, Employee, Supplier, Expert), confirm the phone number with a six-digit SMS code, verify email with a second one-time code, and log in securely
- Choice of second sign-in step: SMS, email or authenticator app
- Human verification on login and registration with Cloudflare Turnstile
- Recover a forgotten password with a time-limited, one-use email link
- Passwords require at least 8 characters, including uppercase, lowercase, a digit, and a symbol; the forms show a live strength meter
- Profile page with picture upload (JPG, PNG, WEBP, max 2 MB) and editable details
- Community space: publish posts (with categories), comment, like, edit/delete your own content
- Plant Doctor: upload a photo of a leaf or plant and get an AI diagnosis with severity, treatment steps and prevention advice
- Equipment: publish your machines and tools to a shared catalogue with photo, category, condition, quantity and price

**For farmers**
- Create, edit and delete farms (name, location, area in hectares)
- Record the tree types growing on each farm: type, quantity, area and planting year
- Add or edit all tree types of a farm from one dynamic form (1 to 50 types)

**For administrators**
- Dashboard with live user statistics per role
- Full user management: edit details and role, upload pictures, delete users
- Manage any user's farms and tree types

**UI/UX**
- Responsive interface with refreshed account flows and consistent AGREA green styling
- Animated login/register screen, collapsible mobile sidebar, animated stat counters
- Respects the user's reduced-motion setting

## Tech stack

| Layer | Technology |
|-------|------------|
| Backend | PHP 8 (PDO), no framework |
| Database | MySQL / MariaDB |
| Frontend | HTML, CSS (custom design system), vanilla JavaScript |
| Server | Apache (XAMPP) |

## Project structure

The project follows a simple MVC architecture with a single front controller.

```
AGREA/
├── index.php                 # Front controller / router (?action=...)
├── create_admin.php          # One-time admin account setup (CLI / localhost only)
├── config/
│   ├── database.php          # PDO connection
│   ├── session.php           # Session setup + CSRF helpers
│   ├── notifications.php     # Email delivery
│   └── notifications.local.example.php # Local settings template; copy to notifications.local.php
├── controllers/
│   ├── UserController.php    # Auth, profiles, user management
│   ├── FarmController.php    # Farm CRUD (farmer + admin)
│   ├── TreeController.php    # Tree types per farm (farmer + admin)
│   ├── PlantDoctorController.php # Photo upload + AI diagnosis CRUD
│   └── EquipmentController.php   # Equipment catalogue CRUD
├── models/
│   ├── User.php
│   ├── LoginSecurity.php     # Sign-in method choice
│   ├── Totp.php              # Authenticator app codes
│   ├── Farm.php
│   ├── Tree.php
│   ├── PlantScan.php
│   └── Equipment.php
├── views/
│   ├── frontoffice/          # login, register, profile, farm and tree forms
│   ├── backoffice/           # admin dashboard, users, user farms and trees
│   ├── farms/                # farmer farm list and farm details
│   ├── community/
│   ├── plantdoctor/          # scan gallery, upload form, diagnosis page
│   ├── equipment/            # catalogue, form, item detail
│   └── shared/               # sidebar, auth hero, tree form fields
├── database/                 # schema.sql + test_data.sql
└── assets/
    ├── css/style.css         # Design system
    ├── js/app.js             # UI enhancements
    └── images/               # logo/ and profiles/ (uploads)
```

## Getting started

### Requirements
- PHP 8.0 or newer with the `pdo_mysql` and `fileinfo` extensions
- MySQL or MariaDB
- Apache (for example [XAMPP](https://www.apachefriends.org/))

### Installation

1. **Clone the repository** into your web root (for example `htdocs`):
   ```bash
   git clone https://github.com/<your-username>/AGREA.git
   ```

2. **Create the database**: in phpMyAdmin, import `AGREA+/database/schema.sql` (it creates the `agrea` database and every table).

3. **Optional test data**: then import `AGREA+/database/test_data.sql`. Test accounts are listed at the top of that file.

4. **Configure the connection** in `config/database.php` if your credentials differ from the defaults:
   ```php
   private $host = "localhost";
   private $dbname = "agrea";
   private $username = "root";
   private $password = "";
   ```

5. **Add your logo** at `assets/images/logo/AGREA.png`.

6. **Make the upload folder writable**: `assets/images/profiles/`.

7. **Create the first administrator** from a terminal:
   ```bash
   php create_admin.php
   ```
   Default account: `admin@agrea.com` / `00000000`. **Change this password after your first login.**

8. **Open the app** at `http://localhost/AGREA/`. The login page is the default page.

### Account verification and sign-in security

New accounts confirm their **phone number** with a six-digit SMS code, then their email, before they can sign in.

Each member chooses the second sign-in step in **My Profile > Security**:

| Choice | Needs |
|--------|-------|
| Password only | nothing (not allowed for administrators) |
| SMS code | a phone number on the account |
| Email code | a verified email address and working mail delivery (or the `log` driver) |
| Authenticator app | Google Authenticator or similar; works offline |

Changing the choice requires the current password. An account that never chose keeps SMS if it has a phone number. If a member loses their authenticator, reset it in phpMyAdmin:

```sql
UPDATE users SET login_method = NULL, totp_secret = NULL WHERE mail = 'member@example.com';
```

### Form validation

All checks in the browser are done by `assets/js/validate.js` (no HTML5 validation): add `data-rules="required|email"` to a field. The server checks the submitted data again.

### Human verification (Cloudflare Turnstile)

`config/captcha.php` renders a Turnstile widget on login and registration and checks the token server-side against `challenges.cloudflare.com`. Copy `config/captcha.local.example.php` to `config/captcha.local.php` and fill in your own site key and secret key (Cloudflare dashboard → Turnstile → Add site). That local file is ignored by Git.

Without keys the code falls back to Cloudflare's **published test keys**, which render the widget and let every challenge pass — fine for a classroom demo, useless against real bots. Set `"enabled" => false` in `config/captcha.local.php` to work offline; the check is then skipped and a warning is written to the log.

### Phone codes (SMS)

`config/sms.php` sends the one-time codes and ships with four drivers, selected by `"driver"` in `config/sms.local.php`:

| Driver | What it does | What you need |
|--------|--------------|---------------|
| `dev` (default) | Writes the code to `storage/logs/sms.log` and shows it on the verification page | nothing |
| `telegram` | Sends the code to one Telegram chat — a real code on a real phone, instantly and for free | a bot token from [@BotFather](https://t.me/BotFather) and your numeric id from [@userinfobot](https://t.me/userinfobot) |
| `twilio` | Real SMS to the member's number | Account SID, Auth Token and a sender from the [Twilio console](https://console.twilio.com) |
| `vonage` | Real SMS to the member's number | API key, secret and sender from the [Vonage dashboard](https://dashboard.nexmo.com) |

Test whichever driver is configured before touching the site:

```bash
cd AGREA+
php sms_test.php +21612345678
```

Notes for Tunisia: an alphanumeric sender ("AGREA") usually needs to be pre-registered with the operator, trial accounts only reach verified numbers, and international A2P routes are sometimes filtered — always send one test to a local SIM first. `telegram` is a single shared channel (every code reaches the same chat), so it is meant for demos and stop-gaps; Twilio or Vonage are the per-user path, and a local Tunisian gateway is the cheapest and most reliable once you have a company account.

Codes are stored as password hashes, expire after five minutes, allow five attempts, and are throttled to one send per minute. `storage/` is denied by `.htaccess` and ignored by Git, and every `config/*.local.php` holding credentials is git-ignored.

### Plant Doctor (AI diagnosis)

`config/ai.php` has two drivers. `"gemini"` sends the photo to Google Gemini (vision) and asks for a strict JSON answer — get a **free** key at [Google AI Studio](https://aistudio.google.com/apikey), then set `driver` and `gemini_key` in `config/ai.local.php`. `"demo"` answers from a small built-in knowledge base with no key, no network and no cost; it is deterministic (the same photo always gives the same answer) and the interface labels every demo result clearly. A `gemini` driver with an empty key quietly falls back to `demo` instead of breaking the page.

Photos are validated by real MIME type (JPG/PNG/WEBP, 4 MB max) and stored under `assets/images/plants/` with random names. The diagnosis, its confidence, severity, treatment and prevention steps are stored on the scan row, so opening a conversation never calls the API again; "Analyse again" does.

The page works like a chat: the first message carries the photo and your notes, the assistant answers with the diagnosis, and every follow-up question stays in the same thread with the photo and the previous answers as context (`plant_messages`). The history rail lists each conversation with its photo, crop, diagnosis and date, plus **edit** and **delete** actions, so the whole CRUD stays one click away.

### Plant Doctor subscription

The Plant Doctor is the paid part of AGREA. A new account gets **3 free analyses**; after that any new photo or follow-up question needs an active plan. Monthly (19 TND) and 3‑month (49 TND) plans sit in `config/billing.php`; buying again extends from the current end date. Reading history, editing and deleting a scan stay free.

`config/billing.php` also holds the payment driver. It ships as `demo`: the checkout page shows the reference, the amount and a clear "no card is charged" notice, and pressing **Pay** marks the local payment row as paid and activates the subscription — enough to demonstrate and test the whole flow offline. Swapping in a real gateway (Stripe Checkout, PayPal) means replacing that step with the provider redirect plus a webhook that does the same `payments` + `users.plant_subscription_until` update; **never trust the browser to confirm a payment in production**.

Payments are audited in the `payments` table (reference, plan, amount, currency, status, provider, paid_at), so a cancelled or failed attempt stays visible. To replay the demo, reset one account:

```sql
UPDATE users SET plant_trial_scans = 0, plant_subscription_until = NULL WHERE mail = 'admin@agrea.com';
```

### Equipment catalogue

Every signed-in member manages their own inventory (name, category, brand, condition, quantity, price, location, description, photo, availability) and the whole catalogue is browsable with category filters and a text search. Ownership is enforced on every write and on the delete action; admins can see every item but can only edit their own.

### Email verification and password recovery

Codes and reset links are delivered by `agrea_send_email()`. Its driver comes from `config/notifications.local.php`: `"mail"` sends through PHP `mail()`/SMTP, `"log"` writes the message to `storage/logs/mail.log` and shows the code on the verification page (useful before SMTP is configured). Copy `config/notifications.local.example.php` to `config/notifications.local.php`, then set `AGREA_BASE_URL`, `AGREA_MAIL_FROM` and `AGREA_MAIL_DRIVER` there. That local file is ignored by Git; do not commit it. The example URL assumes the app is installed at `C:\xampp\htdocs\AGREA-final\AGREA+`.

Email verification codes and password-reset links use PHP `mail()`. For Gmail, create a Google App Password (not your regular Gmail password), then configure XAMPP's `sendmail.ini` for `smtp.gmail.com`, port `587`, TLS/STARTTLS, and SMTP authentication with your Gmail address and App Password. In `php.ini`, enable the XAMPP `sendmail.exe` path for `sendmail_path`, set `sendmail_from` to the same Gmail address, and restart Apache. Never put the App Password in project source or send it in chat.

Typical `sendmail.ini` values (use your own address/App Password):

```ini
smtp_server=smtp.gmail.com
smtp_port=587
smtp_ssl=auto
auth_username=your-address@gmail.com
auth_password=GOOGLE_APP_PASSWORD
force_sender=your-address@gmail.com
```

In `php.ini`, set `sendmail_path = "\"C:\xampp\sendmail\sendmail.exe\" -t"` and `sendmail_from = your-address@gmail.com`. Then restart Apache.

Keep the Gmail App Password out of source control. Email verification codes expire after 10 minutes and allow at most five guesses. Existing accounts remain verified during the automatic database upgrade.

## Database

- `AGREA+/database/schema.sql`: structure only. Safe to import again on an existing database; it adds missing tables and columns and keeps the data.
- `AGREA+/database/test_data.sql`: test accounts and sample content.

## Roles

| Role | Access |
|------|--------|
| `farmer` | Profile, community, own farms and trees |
| `client`, `employee`, `supplier`, `expert` | Profile, community |
| `admin` | Everything above plus dashboard and user, farm and tree management |

## Routes

All pages go through `index.php?action=<name>`.

| Action | Description | Access |
|--------|-------------|--------|
| `login` (default), `register`, `verifyAccount`, `verifyEmail`, `resendVerification` | Authentication and email verification | Public / pending account |
| `verifyPhone` | Six-digit SMS code (registration and two-step login) | Pending account |
| `plantDoctor`, `plantScanSave`, `plantScan`, `plantScanAnalyze`, `plantScanDelete`, `plantChatSend` | Plant Doctor conversations and AI diagnosis | Logged in |
| `plantPaywall`, `plantCheckout`, `plantPay` | Subscription plans and payment | Logged in |
| `equipment`, `equipmentSave`, `equipmentItem`, `equipmentDelete` | Equipment catalogue and own items | Logged in |
| `forgotPassword`, `resetPassword` | Password recovery | Public |
| `profile`, `editProfile`, `logout` | Own account (admins see the dashboard on `profile`) | Logged in |
| `community`, `createPost`, `editPost`, `deletePost`, `toggleLike`, `addComment`, `deleteComment` | Community posts, comments and likes | Logged in |
| `adminCommunity` | Community moderation | Admin |
| `farms`, `farm`, `saveFarm`, `deleteFarm` | Own farms | Farmer, Admin |
| `saveTree`, `deleteTree` | Own farm trees | Farmer, Admin |
| `users`, `editUser`, `deleteUser` | User management | Admin |
| `adminUserFarms`, `adminSaveFarm`, `adminDeleteFarm` | Manage a user's farms | Admin |
| `adminFarmTrees`, `adminSaveTrees`, `adminDeleteTree` | Manage a user's trees | Admin |

## Security

- Passwords hashed with `password_hash()` and verified with `password_verify()`
- New accounts require a one-use, six-digit email confirmation code; login is blocked until the email is verified
- Cloudflare Turnstile token verified server-side (single-use, 300 s) on login and registration; fails closed when the service is unreachable
- Six-digit SMS codes are stored as password hashes, expire after five minutes, allow five attempts, and are throttled to one send per minute
- Phone numbers are normalised to E.164 before they are stored or used to send a code; changing a phone number resets its verified flag
- `storage/logs/` is denied by `.htaccess`; the dev SMS/mail drivers never leave codes reachable over HTTP
- Verification and password-reset tokens are stored as hashes and expire; phone codes allow at most five guesses
- Password reset links are single-use and expire after one hour
- Prepared statements (PDO) for all queries
- CSRF token required on every POST request, checked centrally in `index.php`
- Session cookies set to `HttpOnly` and `SameSite=Lax`, session ID regenerated at login
- Output escaped with `htmlspecialchars()`
- Uploads validated by real MIME type and size, stored under random file names
- Destructive actions (delete user, farm, tree) are POST-only
- `.htaccess` files deny direct web access to `config/`, `controllers/`, `models/`, `views/` and `database/`
- `create_admin.php` only runs from the command line or localhost

## Design

| Name | Hex |
|------|-----|
| Forest Green | `#1F4531` |
| Medium Green | `#38761D` |
| Light Green | `#85CF88` |
| White | `#FFFFFF` |

Typeface: [Plus Jakarta Sans](https://fonts.google.com/specimen/Plus+Jakarta+Sans), loaded from Google Fonts with system fonts as fallback.

## Roadmap

- Admin reports and platform settings (placeholders already on the dashboard)

## Contributing

1. Fork the project
2. Create a feature branch: `git checkout -b feature/my-feature`
3. Commit your changes and push the branch
4. Open a pull request

## License

Add a license of your choice (for example MIT) before publishing.


## Farm map, tree statistics and page lists

- Farm forms have a map: search a place, click or drag the pin, use "My location", or type coordinates. It needs an internet connection (Leaflet with OpenStreetMap; no API key).
- Administrators have a "Trees Statistics" page with a CSV download.
- Lists show 8 items per page.
- After updating, import `database/schema.sql` again to add the farm coordinate columns.

## Tree recognition from a leaf photo

Farms → a farm → **Identify a tree by its leaf**. The photo goes to Google Gemini, which returns the
tree name, the Latin name, a confidence score and other possibilities. **Add to this farm** opens the
tree form with the name filled in. The photo is not stored.

Setup (needs internet and the PHP `curl` and `fileinfo` extensions):

1. Get an API key at https://aistudio.google.com/apikey
2. Copy `AGREA+/config/ai.local.example.php` to `AGREA+/config/ai.local.php`
3. Put your key in `gemini_key`. Keep `driver` set to `gemini`.

`ai.local.php` is ignored by Git. Never commit your key. The same file also turns on real Plant Doctor analyses.
There is no offline demo for leaf recognition: without a key the page says it is not set up.
