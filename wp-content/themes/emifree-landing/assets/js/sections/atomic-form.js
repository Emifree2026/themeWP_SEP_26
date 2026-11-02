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
 * There is deliberately NO product prefill, NO honeypot injection and NO
 * nonce refresh here any more:
 *   - ?quote=<slug> source-product tracking has been dropped,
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
    var NAME_PREFIX = 'Emifree Contact';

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

    // ----- Boot ---------------------------------------------------------------
    function init() {
        var forms = document.querySelectorAll(FORM_SELECTOR);
        var ours = [];
        Array.prototype.forEach.call(forms, function (form) {
            var name = form.getAttribute('data-form-name') || '';
            if (name.indexOf(NAME_PREFIX) === 0) {
                ours.push(form);
            }
        });

        ours.forEach(function (form) {
            var ts = ensureTimestampField(form);
            installTimingGuard(form, ts);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
