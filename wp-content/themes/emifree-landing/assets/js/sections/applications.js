/**
 * Applications section — the card disclosure.
 *
 * WHY THIS FILE EXISTS
 * --------------------
 * The classic theme opens an application card's description on hover, and on
 * a phone on TAP: the card is an `<article tabindex="0">`, so a tap focuses
 * it and `group-focus-within` reveals the body.
 *
 * The Elementor landing document cannot reproduce that. The card is an atomic
 * container, and the widget's schema has only `tag` and `link` — there is no
 * way to give it a `tabindex`, and a tap on a container focuses nothing. The
 * reveal is also a DESCENDANT effect, which the atomic style converter
 * cannot express (it accepts only `&:hover` / `&:focus` / `&:active`).
 *
 * So this script does what the classic's markup did:
 *
 *   - it makes each card FOCUSABLE, with the classic's `aria-label` (the
 *     card's own title) and an `aria-expanded` that tracks the state;
 *   - it toggles the SAME custom properties the card's `:hover` rule sets,
 *     so the two mechanisms cannot disagree about what "open" looks like;
 *   - on a device with a pointer the CSS hover does the opening and the
 *     script only leaves the card keyboard-operable; on a TOUCH device the
 *     script does the opening, because there is no hover there.
 *
 * The cards are found by their `_cssid` — `app-<slug>-card` — which the
 * atomic editor renders as the element's DOM id.
 */

( function () {
	'use strict';

	var OPEN_MAX = '24rem';
	var OPEN_OPACITY = '1';
	var CLOSED_MAX = '0rem';
	var CLOSED_OPACITY = '0';

	/**
	 * Set the card open or closed.
	 *
	 * @param {HTMLElement} card  The card.
	 * @param {boolean}      open  Whether it is open.
	 */
	function setOpen( card, open ) {
		card.style.setProperty( '--emifree-app-body-max', open ? OPEN_MAX : CLOSED_MAX );
		card.style.setProperty( '--emifree-app-body-opacity', open ? OPEN_OPACITY : CLOSED_OPACITY );
		card.setAttribute( 'aria-expanded', open ? 'true' : 'false' );
	}

	function init() {
		var cards = document.querySelectorAll( '[id$="-card"]' );
		if ( ! cards.length ) {
			return;
		}

		Array.prototype.forEach.call( cards, function ( card ) {
			var title = card.querySelector( 'h3' );
			var label = title ? title.textContent.trim() : '';

			// The classic's `<article tabindex="0" aria-label="…">`.
			card.setAttribute( 'tabindex', '0' );
			card.setAttribute( 'role', 'button' );
			card.setAttribute( 'aria-expanded', 'false' );
			if ( label ) {
				card.setAttribute( 'aria-label', label );
			}

			// The POINTER TYPE is the signal, not the pointer's presence:
			// a mouse click must not close the card the CSS hover just
			// opened, but a finger has to open it.
			var lastPointerType = 'mouse';

			card.addEventListener( 'pointerdown', function ( event ) {
				lastPointerType = event.pointerType || 'mouse';
			} );

			card.addEventListener( 'click', function ( event ) {
				if ( 'touch' !== lastPointerType && 'pen' !== lastPointerType ) {
					return;
				}
				event.preventDefault();
				setOpen( card, 'true' !== card.getAttribute( 'aria-expanded' ) );
			} );

			card.addEventListener( 'keydown', function ( event ) {
				if ( 'Enter' !== event.key && ' ' !== event.key ) {
					return;
				}
				event.preventDefault();
				setOpen( card, 'true' !== card.getAttribute( 'aria-expanded' ) );
			} );
		} );
	}

	if ( 'loading' === document.readyState ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}
} )();
