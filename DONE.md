# AGREA — What is done

Full tracker of completed work on the `farms-ai` branch.
Snapshot: **29 Dec 2026** · branch `farms-ai` · latest code commit `8927da3` · 17 commits + this tracker.

Legend: ✅ done · 📦 local only (not committed to the app repo) · ⏳ open

---

## 1. Platform & security

| # | Item | Commit |
|---|---|---|
| 1 | PHP 8 MVC application: front controller (`index.php`), action routing, controllers, models, views, PDO + MariaDB, session, CSRF, role-based access | `f59aac4` |
| 2 | Authentication: registration (farmer / client / employee / supplier / expert), email + phone verification, password policy with strength meter, password reset | `f59aac4` |
| 3 | Second sign-in step (SMS / email / authenticator app), passkeys / Face ID, phone login, Cloudflare Turnstile | `f59aac4`, `30d71a4` |
| 4 | Security headers: Content-Security-Policy, X-Frame-Options, Referrer-Policy, Permissions-Policy, secure cookies, session use-strict-mode | `22a2d36` |
| 5 | Local secrets kept out of git (`*.local.php`), `storage/` protected and ignored | `f59aac4` |
| 6 | Admin back-office: user statistics per role, user management, community moderation, complaints, training, audit logs | `f59aac4` |
| 7 | Redesigned profile page (identity card, personal details, security cards, passkeys) | `22a2d36` |
| 8 | Comment editing with “· edited” indicator | `22a2d36` |
| 9 | Global site footer (contact e-mail, copyright, translated) | `22a2d36` |
| 10 | Test data cleaned and re-seeded: 11 members, 5 farms, 6 posts, 3 equipment listings, 4 shop products, 2 orders, 4 plant scans — demo labels removed | DB (no commit) |

## 2. Landing / public site

| # | Item | Commit |
|---|---|---|
| 11 | Public Apple-like landing page at `/` (EN / FR / AR): hero + CTA, how it works, FAQ, footer; logged-in users go to the app home | `1c295dc` |
| 12 | Landing hero: 4 photos as a rotating stack (one featured, sides peeking) with dots, each photo paired with a feature (Plant Doctor, Equipment, Community, Farm shop) | `22a2d36` |
| 13 | Landing theme toggle + 3 new hero photos | `22a2d36` |
| 14 | Dark landing: pure black page, green accent only | `7e6210d` |

## 3. Design system & themes

| # | Item | Commit |
|---|---|---|
| 15 | App-wide Apple-like minimal theme (`apple.css`): white canvas, ink type, green brand accent, pill buttons; auth pages restyled | `7c94997` |
| 16 | Outline SVG icons everywhere (sidebar, drawer, account menu, community categories) — no emoji icons | `729a501` |
| 17 | Apple-style dark mode: `#000` page, `#1c1c1e` cards, `#2c2c2e` elevated, `#38383a` hairlines, `#f5f5f7` / `#a1a1a6` text, green only as accent | `7e6210d` |
| 18 | Dark mode fixes for Plant Doctor, paywall, library, home toolkit and cards (removed every hard-coded light surface) | `e588989`, `6556ef6` |
| 19 | Softer cards and bigger, easier-to-click controls site-wide (min 40 px targets, focus rings, active press, pill buttons) | `e588989` |

## 4. Community (Reddit-style)

| # | Item | Commit |
|---|---|---|
| 20 | Up/down voting, single-post page, subreddits sidebar, vote API | `5b24e65` |
| 21 | Composer + comment likes + infinite-scroll feed (hero banner removed) | `0eed8be` |
| 22 | Hot sort, trending, search, karma badges, saves, awards, best answer, threaded replies, share (tip cards removed) | `acd8813` |
| 23 | Category stories bar removed | `729a501` |
| 24 | Reactions experiment reverted to the old votes; comment likes restored; comment editing kept | `22a2d36` |

## 5. Equipment

| # | Item | Commit |
|---|---|---|
| 25 | Live filters, invoice PDF, notification bell + watches | `30d71a4` |
| 26 | Interactive map + “near me” (Leaflet / OpenStreetMap), verified seller badges | `edae301` |
| 27 | Owner ↔ member messaging: inbox, thread, notifications | `edae301` |
| 28 | Message link on cards, clearer owner actions, owner redirected to inbox when no conversation, demo listings seeded | `e675a3b` |

## 6. Farms & dashboard

| # | Item | Commit |
|---|---|---|
| 29 | Farm management: map locations, tree records, tree statistics | `f59aac4` |
| 30 | New farmer dashboard for every user: hero, seasonal notes, live weather (Open-Meteo), farm atlas with stats, toolkit cards, announcement | `22a2d36` |
| 31 | Photos for farms, trees and products; product delete | `22a2d36` |
| 32 | “Coming up in the field” — treatment reminders card on the dashboard | `171830e` |

## 7. Plant Doctor

| # | Item | Commit |
|---|---|---|
| 33 | Photo diagnosis chat, follow-up conversation, history, PDF report, 20-entry plant library with search, trial / pro plans and demo checkout | `f59aac4`, `30d71a4` |
| 34 | Custom reminders (date + title + note) and Done / Undo on every reminder | `171830e` |
| 35 | “Products related to this plant” from the farm shop with add-to-cart | `171830e` |
| 36 | Layout: chat alone in the panel; treatment schedule + farm shop moved below (two columns); “Go Premium” always visible in the header | `48a0213` |
| 37 | Demo analyser is crop / notes aware (a tomato leaf returns a tomato problem) | `8927da3` |
| 38 | ⏳ Real Gemini vision for the diagnosis | needs a Gemini API key |

## 8. AGREA Assistant

| # | Item | Commit |
|---|---|---|
| 39 | Multi-conversation chat (DB), floating widget on every page, EN / FR / AR auto-language, feedback, action buttons, voice input | `edae301` |
| 40 | Send a plant photo in the chat (analysed like Plant Doctor); persistent voice replies + replay button + widget voice | `171830e` |
| 41 | History: search, rename, export PDF | `171830e` |
| 42 | Nicer chat + widget UI (search, tools on hover, badges, photo bubbles, round controls) | `171830e` |

## 9. Farm shop & commerce

| # | Item | Commit |
|---|---|---|
| 43 | Products, cart, orders, PDF invoices, seller orders | `f59aac4`, `30d71a4` |
| 44 | Product photos, product deletion, shop styling polish | `22a2d36`, `57102b3` |

## 10. Payments / billing

| # | Item | Commit |
|---|---|---|
| 45 | Plant Doctor Pro: plans (monthly 19 TND / 3 months 49 TND), paywall, checkout, payments table (demo driver — no real card charged) | `f59aac4` |

---

## What was verified

| Check | Result |
|---|---|
| `php -l` on the application | 115 files, 0 errors |
| `node --check` on modified JS (`app`, `landing`, `community`, `dashboard`, `assistant`, `assistant-widget`) | OK |
| Functional tests (HTTP): assistant text + photo + rename + PDF; reminders add / home / done / undo; shop suggestions; landing 4 slides | OK |
| Light + dark screenshots: landing, login, home, community, profile, shop, equipment, Plant Doctor, library, paywall, checkout, chat, training, farms, orders, cart, admin, widget | OK |
| Dark audit across 14 pages (backgrounds + borders) | only the white brand logo tile and the active sort pill remain (intentional) |

## Local deliverables (not in the app repo)

| Item | Where | Status |
|---|---|---|
| Marketing video draft, 3:50, 1920×1080, voice-over (6 slots marked “AI B-ROLL SLOT”) | `video/draft/AGREA-draft-3m50.mp4` | 📦 |
| Video scenario, AI prompts, SRT, raw screenshots and recordings | `video/` | 📦 |
| LinkedIn package: 265-word post, report page, 9 images + 18 extras, architecture diagram (site style) | `linkedin/` | 📦 |
| Architecture diagram (Apple-light, same style as the site) | `linkedin/images/09-architecture.png` | 📦 |

## Still open

| Item | Note |
|---|---|
| ⏳ Real AI in Plant Doctor / Assistant | needs a free Gemini API key in `config/ai.local.php` (`driver => gemini`). Until then the crop-aware demo fallback is used. |
| ⏳ Admin 2FA | the team version uses password only; decide whether to restore e-mail/SMS 2FA for admins. |
| ⏳ Online deployment | the app currently runs on XAMPP (`http://localhost/AGREA-final/AGREA+`); no production URL yet. |
| ⏳ LinkedIn post | publish from the personal account, then paste the link + screenshot into `AGREA-LinkedIn-post-report.docx`. |
| ⏳ AI b-roll for the video | the 6 slot cards are ready to be replaced with generated clips. |
| ⏳ Video / LinkedIn folders in git | currently local only; can be committed if wanted. |
