# Elementor Pro contact form (EN + DE)

Status: **EN form is live on post 72** (published). **DE form is built and tested in a
draft document (post 135)** — see "German form plan" below.

The classic PHP contact form (`template-parts/partials/contact-form.php` +
`assets/js/sections/contact.js` + `emifree_handle_contact_submit()`) and the
`emifree-elementor-bridge` plugin are **untouched and still in use** by `/en/` and `/de/`.
They are only retired once the Elementor page is the live landing page.

---

## 1. What is in the repository

| File | Purpose |
|---|---|
| `inc/atomic-form.php` | Server side of the Pro form: the shared antispam core, the atomic spam filter, asset loading. |
| `assets/js/sections/atomic-form.js` | Client side of the Pro form: injects the antispam timestamp, holds back too-fast submits. |
| `functions.php` | `emifree_handle_contact_submit()` (classic path) calls the **shared** antispam core `emifree_contact_antispam_core()` and keeps its **own** honeypot check; the classic prefill strings come from `emifree_contact_prefill_messages()`. |
| `inc/contact.php` | `emifree_contact_recipient_email()` (unchanged) — the classic inbox. |

Both languages share **one** server-side implementation: the antispam core is
language-agnostic. Only the visible strings differ.

### Removed on purpose (2026-10-29)

| Removed | Where it used to live | Why |
|---|---|---|
| Hidden `product` / `product_label` fields | EN `28aa4bb9`/`4e4e106f`, DE `7631a084`/`5fcad38f` | Source-product tracking is not wanted any more. |
| `?quote=<slug>` prefill (JS + server-side slug whitelist) | `atomic-form.js`, `emifree_atomic_form_subject()` | Same. The **classic** form keeps its own prefill (see §4). |
| Subject rewrite via `wp_mail` filter | `emifree_atomic_form_filter_mail()` | It only existed to inject the product tag (Elementor Pro does not resolve shortcodes in the subject). Without product there is nothing to inject — the subject is a fixed string. |
| Custom honeypot (`website_url`) on the Pro path | `atomic-form.js`, `emifree_contact_antispam_core()` | Elementor Pro's atomic form has no honeypot field type; the classic form keeps its own honeypot check (see §4). |
| Nonce-refresh endpoint `emifree_refresh_form_nonce` | `inc/atomic-form.php`, `atomic-form.js` | Removed by decision — see §5. |

## 2. The English form (post 72, live)

* Document: post 72 “Elementor Preview”, section appended **after Knowledge**
  (`mode=append`, `parent_id=document`).
* Section element id `765cb5f5`, `_cssid: contact` → renders as
  `<section … id="contact">`. The id sits on the **section element itself**, so
  `#contact` anchors work.
* Form element id `6402f4f4`, form name `Emifree Contact (EN)`.
* Field element ids / submitted names:

  | Field | Element id | Submitted name | `_cssid` |
  |---|---|---|---|
  | Name | `7e83f8be` | `name` | `name` |
  | Email | `2f99e00a` | `email` | `email` |
  | Company | `2eb63f4` | `company` | `company` |
  | Message (textarea) | `3853e948` | `message` | `message` |

  The textarea carries `_cssid: 'message'` explicitly, so the submitted field name is
  deterministic (`name` → `_cssid` → element id).
* Actions after submit: `email`, `collect-submissions`.
* Success / error message elements are present (`e-form-success-message` /
  `e-form-error-message`).
* Heading: `<h2>Ready for cleaner air?</h2>` — a **single** element, one colour
  (`#18181b`, same as the other section headings on the page). There is no `<span>`
  inside it any more: Elementor strips the attributes of nested elements, so a styled
  span rendered unstyled (dark text inside a blue heading). Either the whole `h2` gets
  one colour, or the `h2` itself is styled.

## 3. Mail settings (both languages)

| Setting | Value | Why |
|---|---|---|
| `from` | `info@emifree.com` | A real mailbox on the sending domain. Elementor Pro’s default is `email@<site-domain>`, which fails SPF/DKIM on emifree.com. |
| `from-name` | `Emifree` | Brand. |
| `to` | `contact.website@emifree.com` | The lead inbox (same address `emifree_contact_recipient_email()` returns in production). |
| `reply-to` | `[email]` | Elementor resolves shortcodes in `reply-to`, so the visitor’s address becomes the reply address. |
| `send-as` | `plain` | Plain text, exactly like the classic form’s body. (The atomic settings sanitiser strips HTML from the message prop, so an HTML body is not possible.) |
| `subject` | `New contact form submission from Emifree` | Fixed string. Elementor Pro does **not** resolve shortcodes in the subject (`actions/email-action.php` uses the subject verbatim), so no visitor field can be added without reintroducing a `wp_mail` subject filter — which is exactly what was removed. The visitor's name is the first line of the body. |

Body (plain text, same layout as the classic form minus the product line):

```
Name: Jane Doe
Email: jane.doe@example.com
Company: Emifree Test GmbH

Message:
I would like a quote for a workshop filtration installation.
```

## 4. Spam protection on the Pro path

Elementor Pro’s atomic form has **no honeypot field type** and its only built-in option
is Akismet, which needs the Akismet plugin *plus* an API key. On this site the Akismet
plugin is **not installed**, and the prop is only added to the schema when the plugin is
active *and* keyed
(`modules/atomic-form/classes/akismet.php` → `is_akismet_active()`). A dry run with
`akismet-enabled: true` therefore returns:

```
[contact-form] Property "akismet-enabled" is not supported on element type "e-form" and was skipped.
```

So the prop **cannot** be set today, and it would do nothing even if it could.

The Pro path is therefore protected by the shared core
(`inc/atomic-form.php` → `emifree_contact_antispam_core()`), wired into Elementor Pro’s
own filter `elementor_pro/atomic_forms/spam_check`:

1. **Timing window** — hidden `emifree_ts` (seconds since epoch) injected at runtime by
   `atomic-form.js` and re-anchored on the first real interaction. Rejected when the
   timestamp is missing (`ts_missing`), or `now - ts < EMIFREE_CONTACT_MIN_SECONDS` (3)
   or `> EMIFREE_CONTACT_MAX_SECONDS` (3600) (`ts_out_of_range`).
2. **Per-IP rate limit** — 3 submissions/hour, transient keyed by
   `emifree_contact_ip_<sha256(ip)>`. The classic form uses the same key, so the limit is
   shared across both paths (`rate_limited`).

There is **no honeypot on the Pro path any more** (removed by decision). A submission
that is **not** one of our forms (form name does not start with `Emifree Contact`) is
left completely untouched — the filter returns early.

### What the classic `/en/` and `/de/` forms keep

The classic forms are hand-written PHP forms, **not** Elementor forms, so “Elementor
already has a honeypot” does not apply to them. They keep:

1. **Honeypot** `website_url` (off-screen, `aria-hidden`, `tabindex=-1`) — checked in
   `emifree_check_contact_antispam()` (functions.php). Non-empty ⇒ rejected, error code
   `honeypot`, generic message, HTTP 400 — unchanged.
2. **Timing window** — same shared core, same limits.
3. **Per-IP rate limit** — same shared counter.
4. **Product prefill** (`?quote=<slug>` → hidden `product` / `product_label` + prefilled
   message) and the classic subject `[<site>] [<product>] New contact form submission from
   <name>` — untouched, because the classic pages are still the live pages.

Client-side nicety (both paths): a real visitor who submits within the 3 s window
(browser autofill makes this easy) would be told “flagged as spam”, i.e. a lost lead.
`atomic-form.js` therefore catches the submit event in the **capture phase** and
re-dispatches it once the minimum window has passed. The server rule itself is
unchanged.

## 5. Nonce / cache — **no theme-side nonce refresh**

The Pro form posts `_nonce = elementorFrontendConfig.nonces.atomicFormsSendForm`, which
Elementor inlines into the page HTML; the server verifies it with `wp_verify_nonce()`.
On a page that is served from cache for longer than the nonce lifetime (WordPress
nonces live 12–24 h) every submit fails with “Security check failed”.

**Decision: the nonce-refresh endpoint was removed** (`emifree_refresh_form_nonce` is
gone, together with all client-side refresh calls on load / every 30 min / on focus).
Nothing else was changed:

* No cache rule was touched — the landing page stays cacheable.
* The nonce is Elementor’s own value; there is nothing in the theme to refresh.
* If the production page is cached for more than a nonce lifetime, the fix is a **cache
  exclusion for the landing page at deploy time** (a hosting/deployment decision, not a
  theme change).

## 6. German form plan

**Decision: one Pro form per language document** (two forms, not one form with
switchable labels).

* An Elementor document is a single static tree; the German landing page is a separate
  document anyway, so a “language switch” inside one form would mean shipping both
  label sets into both documents and hiding half of them.
* The *logic* is not duplicated: the spam core is shared in the theme
  (`inc/atomic-form.php`), so only the visible strings are per language. The language is
  detected from the form name (`Emifree Contact (DE)`) — not from the URL — so it also
  works on a draft or a sub-path installation.

**What is already done**

* German Elementor document created: post 135 “Elementor Vorschau (DE)”
  (`elementor-create-page`, **draft**, not published).
* German contact section appended (section id `2a7fe562`, `_cssid: contact` →
  `id="contact"`), form id `d6c0585`, form name `Emifree Contact (DE)`.
* German labels/placeholders copied verbatim from
  `template-parts/section-contact-de.php` + `template-parts/partials/contact-form.php`:
  *E-Mail an uns / Rufen Sie uns an / Anfahrt / Schreiben Sie uns eine Nachricht /
  Bereit für sauberere Luft? / Planen Sie Ihr nächstes Filtrationsprojekt …*
  and the form strings *Name/Ihr Name, E-Mail/Ihre E-Mail, Firmenname/Firmenname,
  Nachricht/Erzählen Sie uns von Ihrem Projekt…, Nachricht senden*.
* German heading is a single `h2` (`Bereit für sauberere Luft?`), one colour.
* Same mail settings as the English form (`to`: `contact.website@emifree.com`).

**What is still open for the German page**

1. Port the remaining sections (Hero, Products, Applications, Technology, Knowledge) into
   post 135 — the German Elementor page currently contains **only** the contact section.
   The classic German templates
   (`template-parts/section-*-de.php`) are the source of truth for the copy.
2. Give the document its final slug (e.g. `/vorschau-de/`) and publish it, then point
   the German product CTAs (`/de/?quote=…#contact`) at it.
3. Publish post 72 and post 135 only when the classic pages are retired — until then
   `/en/` and `/de/` must keep serving the classic PHP form.

## 7. Verification evidence (local)

Submissions table: this Elementor Pro version stores atomic-form submissions in
**`wp_e_submissions` + `wp_e_submissions_values`** (the legacy
`elementor_pro_forms_submissions` table does not exist in Elementor Pro 4.3.2 — the
string does not appear anywhere in the plugin). The rows are the same data the classic
Elementor form would show in *Submissions*.

| # | What | Result |
|---|---|---|
| 1 | `elementor-build-composition` dry run (EN, current config) | `success: true`, **no** `warnings` key (the MCP omits it when empty) |
| 2 | Same for DE | `success: true`, no warnings |
| 3 | Warnings mechanism still alive | deliberate bogus prop ⇒ `[contact-field-message] Property "bogus_prop_check" is not supported on element type "e-form-textarea" and was skipped.` |
| 4 | `akismet-enabled` probe | `[contact-form] Property "akismet-enabled" is not supported on element type "e-form" and was skipped.` (prop not in the schema without the plugin + key) |
| 5 | Published post 72, atomic CSS regenerated (`?emifree_rebuild_72=1`) | `local-72-frontend-desktop.css` 50 735 bytes, mobile 4 654, tablet 1 708, render ok 84 014 bytes |
| 6 | Render check | exactly **one** `id="contact"`, on the `<section>` element; `name/email/company/message` inputs present; **no** `product`/`product_label`; heading `<h2>Ready for cleaner air?</h2>` without a `<span>` |
| 7 | **Real browser submit** (headless Chrome, post 72) | form state `success`; row 10 stores `name`, `email`, `company`, `message`, `emifree_ts` — and nothing else |
| 8 | Delivery test with `to = victoria.pedroza@emifree.com` | `From: Emifree <info@emifree.com>` → `To: victoria.pedroza@emifree.com`, `Reply-To: browser.test@example.com`, subject `New contact form submission from Emifree`, plain-text body with the four fields |
| 9 | Final switch to `to = contact.website@emifree.com` (EN + DE) | EN browser submit and DE submit both deliver to `contact.website@emifree.com` with the same From/Reply-To/Subject |
| 10 | German form (post 135, direct AJAX submit with the DE ids) | `allActionsSucceeded: true`, submission row 12 + e-mail to `contact.website@emifree.com` |
| 11 | Honeypot on the Pro path | **accepted** — the custom honeypot layer is gone (log has no `honeypot` entry for the 29-Oct runs) |
| 12 | Spam layer 1 (timestamp missing) | rejected, log `emifree atomic form rejected: ts_missing` |
| 13 | Spam layer 1 (timestamp 2 h old) | rejected, log `…: ts_out_of_range` |
| 14 | Spam layer 2 (4th submit inside the hour) | rejected, log `…: rate_limited` (3 accepted, 4th blocked) |
| 15 | Classic form regression (`/en/`, real POST to `send_contact`) | `Message sent successfully!` + classic e-mail to `test@local.test` |
| 16 | Classic honeypot still active | filling `website_url` ⇒ `Submission could not be processed. Please try again.` |
| 17 | No dangling references | no `emifree_refresh_form_nonce`, no `emifree_atomic_form_filter_mail`, no `emifree_atomic_form_subject`, no `emifree_contact_allowed_product_slugs`, no `prefillMessages` in the atomic path (the classic path still has its own) |

## 8. Follow-ups / notes for the reviewer

* The **“Contact Us!” CTA in post 72 still points to `/en/#contact`** (and one link to
  `/#contact`). The section now provides `id="contact"`, so those can be repointed to
  the in-page anchor — that is the reviewer’s change, not ours.
* `id="contact"` exists on the **section** element (`765cb5f5`), not on an inner wrapper.
* The classic PHP form, its JS, the `emifree-elementor-bridge` shortcode and the
  `[emifree_contact_form]` shortcode are still in place and untouched. The classic path
  still does product prefill and still has its own honeypot — say the word if the
  product tracking should go there as well.
* The German document (post 135) is a **draft**; it is not published.
* Local mail is captured by Mailpit (SMTP `localhost:10001`, HTTP API `127.0.0.1:10000`).
  In local dev `wp-config.php` sets `EMIFREE_CONTACT_RECIPIENT_EMAIL = test@local.test`,
  which only affects the **classic** form. The Pro form always delivers to
  `contact.website@emifree.com`, i.e. the production inbox.
* The Pro form's sender is `info@emifree.com` / “Emifree” — the same brand address the
  classic form uses locally only as a fallback.
