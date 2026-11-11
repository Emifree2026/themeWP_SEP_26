/**
 * Emifree — Elementor Pro (atomic) contact form helper.
 *
 * Loaded on the frontend (no-op when the page has no atomic form).
 *
 * Responsibilities:
 *
 *  1. Antispam timestamp. The Pro atomic form has no honeypot field type
 *     and no Akismet (the plugin/API key are missing, so the
 *     akismet-enabled prop is not even in its schema), so the only
 *     client-side half of our spam protection is the timestamp:
 *
 *       - emifree_ts : page-open timestamp, injected at runtime. The
 *         server rejects a submission when the timestamp is missing, or
 *         when now - ts is outside EMIFREE_CONTACT_MIN_SECONDS ..
 *         EMIFREE_CONTACT_MAX_SECONDS (3 .. 3600 by default). It also
 *         enforces the per-IP rate limit (3/hour).
 *         The field carries a data-interaction-id, which is what
 *         Elementor's atomic form handler uses to collect the fields it
 *         posts.
 *
 *  2. Timing guard. A real visitor who submits within the minimum
 *     window (browser autofill makes that easy) would be told that the
 *     submission "was flagged as spam", i.e. a lost lead. The submit
 *     event is therefore caught in the capture phase and re-dispatched
 *     once the minimum window has passed. The server-side rule is not
 *     weakened by this.
 *
 *  3. Source-product attribution (?quote=<slug>). The product pages
 *     link to /<lang>/?quote=<slug>#contact; this helper reads the
 *     parameter, prefills the message textarea with the starter
 *     sentence of the page language and adds a hidden emifree_quote
 *     field that carries the slug to the server.
 *
 *     The hidden field carries a data-interaction-id, the same pattern
 *     Elementor uses to collect the fields it posts (and the same
 *     pattern as the emifree_ts timestamp above), so the slug travels
 *     with the submission even when the visitor deletes the prefilled
 *     text. On the server the slug is whitelisted against the keys of
 *     emifree_contact_prefill_messages() and the product is added to the
 *     e-mail — see inc/atomic-form.php.
 *
 *     The prefill map and the language of the page are handed over by
 *     the server (window.emifreeAtomicForm.prefillMessages / .lang), so
 *     the client can only ever prefill a slug the server accepts, and it
 *     prefills the sentence of the language the visitor is on.
 *
 *  4. Which forms are "ours". The form-name prefixes come from the server
 *     as well (window.emifreeAtomicForm.namePrefixes — the same list the
 *     server-side spam check uses), so this script protects exactly the
 *     forms the server protects: "Emifree Contact (EN)" on /en/ and
 *     "Emifree Kontakt (DE)" on /de/.
 *
 * There is deliberately NO honeypot injection and NO nonce refresh here:
 *   - the honeypot was dropped (the Pro form has no honeypot field type),
 *   - the nonce-refresh endpoint was removed; the nonce is the one
 *     Elementor inlines into the page
 *     (elementorFrontendConfig.nonces.atomicFormsSendForm). If the page
 *     is served from a cache for longer than the nonce lifetime, submits
 *     fail with "Security check failed" — the fix for that is a cache
 *     exclusion for the landing page at deploy time, not a theme hack.
 */
(function () {
    'use strict';

    var CFG = window.emifreeAtomicForm || {};
    var FORM_SELECTOR = 'form[data-element_type="e-form"]';
    // The form-name prefixes of "our" forms.
    //
    // The authoritative list is the server's: window.emifreeAtomicForm.namePrefixes
    // is emifree_atomic_form_name_prefixes() (inc/atomic-form.php) — the very
    // list the server-side "is this our form?" check uses. The browser and the
    // server therefore recognise exactly the same forms and can never drift
    // apart: "Emifree Contact (EN)" (post 72) and "Emifree Kontakt (DE)"
    // (post 135).
    //
    // FALLBACK ONLY — the hard-coded copy below is used when the localized
    // object is missing entirely (no localization = no script config at all).
    // Keep it in sync with emifree_atomic_form_name_prefixes() in
    // inc/atomic-form.php.
    var FALLBACK_NAME_PREFIXES = ['Emifree Contact', 'Emifree Kontakt'];
    // Name *and* data-interaction-id of the field that carries the
    // source-product slug to the server.
    var QUOTE_FIELD = 'emifree_quote';

    /**
     * The form-name prefixes of "our" forms.
     *
     * The server-provided list (window.emifreeAtomicForm.namePrefixes) with
     * the hard-coded fallback for the case where the localization is
     * missing. Both name the same forms:
     * "Emifree Contact (EN)" and "Emifree Kontakt (DE)".
     */
    function namePrefixes() {
        if (Array.isArray(CFG.namePrefixes) && CFG.namePrefixes.length) {
            return CFG.namePrefixes;
        }
        return FALLBACK_NAME_PREFIXES;
    }

    // ----- 1. Antispam timestamp ---------------------------------------------
    function ensureTimestampField(form) {
        var ts = form.querySelector('input[data-interaction-id="emifree_ts"]');
        if (!ts) {
            ts = document.createElement('input');
            ts.type = 'hidden';
            ts.name = 'emifree_ts';
            ts.setAttribute('data-interaction-id', 'emifree_ts');
            form.appendChild(ts);
        }
        // Anchor the timer to "now" (page open), not to the server render
        // time — on a cached page the two are far apart.
        ts.value = String(Math.floor(Date.now() / 1000));
        anchorOnFirstInteraction(form, ts);
        return ts;
    }

    /**
     * Re-anchor the timestamp to the moment the visitor starts typing.
     *
     * Without this, a tab that was opened (or restored from the browser
     * cache) more than EMIFREE_CONTACT_MAX_SECONDS ago would send a
     * stale timestamp and be rejected as a replay — the visitor did
     * nothing wrong. Re-anchoring on the first real interaction keeps
     * the measured window "first interaction -> submit", which is what
     * the timing check is actually about.
     */
    function anchorOnFirstInteraction(form, ts) {
        if (form.dataset.emifreeTsAnchored === '1') {
            return;
        }
        var handler = function () {
            if (form.dataset.emifreeTsAnchored === '1') {
                return;
            }
            form.dataset.emifreeTsAnchored = '1';
            ts.value = String(Math.floor(Date.now() / 1000));
            form.removeEventListener('focusin', handler, true);
            form.removeEventListener('input', handler, true);
        };
        form.addEventListener('focusin', handler, true);
        form.addEventListener('input', handler, true);
    }

    // ----- 2. Timing guard ----------------------------------------------------
    /**
     * Hold back a submission that would be too fast for the server.
     *
     * The server rejects submissions whose timestamp is younger than
     * EMIFREE_CONTACT_MIN_SECONDS (3s by default) — that is the anti
     * "instant-fire bot" rule. The submit event is caught in the capture
     * phase (on the document, so it runs before Elementor's own handler)
     * and re-dispatched once the minimum window has passed.
     */
    function installTimingGuard(form, ts) {
        if (form.dataset.emifreeTimingGuard === '1') {
            return;
        }
        form.dataset.emifreeTimingGuard = '1';

        var minSeconds = parseInt(CFG.minSeconds, 10);
        if (!minSeconds || minSeconds < 1) {
            minSeconds = 3;
        }

        document.addEventListener('submit', function (event) {
            if (event.target !== form) {
                return;
            }
            if (form.dataset.emifreeSubmitReady === '1') {
                delete form.dataset.emifreeSubmitReady;
                return;
            }

            var anchor = parseInt(ts.value, 10) || Math.floor(Date.now() / 1000);
            var elapsed = Math.floor(Date.now() / 1000) - anchor;
            if (elapsed >= minSeconds) {
                return;
            }

            event.preventDefault();
            event.stopPropagation();

            var button = form.querySelector('button[type="submit"]');
            if (button) {
                button.setAttribute('data-emifree-waiting', '1');
                if ('disabled' in button) {
                    button.disabled = true;
                }
            }

            setTimeout(function () {
                if (button) {
                    button.removeAttribute('data-emifree-waiting');
                    if ('disabled' in button) {
                        button.disabled = false;
                    }
                }
                form.dataset.emifreeSubmitReady = '1';
                if (typeof form.requestSubmit === 'function') {
                    form.requestSubmit();
                } else {
                    form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
                }
            }, (minSeconds - elapsed) * 1000 + 150);
        }, true);
    }

    // ----- 3. Source-product attribution (?quote=<slug>) --------------------
    /**
     * The slug of the ?quote=<slug> parameter, or '' when there is none.
     */
    function quoteSlug() {
        var slug = '';
        try {
            slug = new URL(window.location.href).searchParams.get('quote') || '';
        } catch (e) {
            slug = '';
        }
        return String(slug).trim().toLowerCase();
    }

    /**
     * The prefill entry of a slug: { label, message } in the language of
     * the page. Only a slug the server knows (one of the keys of the
     * localized map) has an entry — an unknown slug is ignored, exactly
     * like on the server.
     */
    function quoteEntry(slug) {
        var map = CFG.prefillMessages;
        if (!slug || !map || !map[slug]) {
            return null;
        }
        var lang = (CFG.lang === 'de') ? 'de' : 'en';
        var entry = map[slug][lang] || map[slug].en;
        if (!entry || !entry.message) {
            return null;
        }
        return entry;
    }

    /**
     * The hidden field that carries the slug to the server.
     *
     * It carries a data-interaction-id, which is how Elementor's atomic
     * form handler collects the fields it posts — the same pattern as
     * the emifree_ts timestamp.
     */
    function ensureQuoteField(form, slug) {
        var field = form.querySelector('input[data-interaction-id="' + QUOTE_FIELD + '"]');
        if (!field) {
            field = document.createElement('input');
            field.type = 'hidden';
            field.name = QUOTE_FIELD;
            field.setAttribute('data-interaction-id', QUOTE_FIELD);
            form.appendChild(field);
        }
        field.value = slug;
        return field;
    }

    /**
     * Prefill the message textarea — but only when it is empty, so a
     * visitor who already wrote something never loses it.
     */
    function prefillMessage(form, entry) {
        var textarea = form.querySelector('textarea[name="message"]') || form.querySelector('textarea');
        if (!textarea) {
            return;
        }
        if (textarea.value && textarea.value.trim() !== '') {
            return;
        }
        textarea.value = entry.message;
    }

    // ----- Boot ---------------------------------------------------------------
    function init() {
        var forms = document.querySelectorAll(FORM_SELECTOR);
        var prefixes = namePrefixes();
        var ours = [];
        Array.prototype.forEach.call(forms, function (form) {
            var name = form.getAttribute('data-form-name') || '';
            for (var i = 0; i < prefixes.length; i++) {
                if (name.indexOf(prefixes[i]) === 0) {
                    ours.push(form);
                    return;
                }
            }
        });

        var slug = quoteSlug();
        var entry = slug ? quoteEntry(slug) : null;

        ours.forEach(function (form) {
            var ts = ensureTimestampField(form);
            installTimingGuard(form, ts);
            if (!entry) {
                return;
            }
            ensureQuoteField(form, slug);
            prefillMessage(form, entry);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
