/**
 * Product page — behaviour for the Elementor product documents.
 *
 * The product pages are Elementor documents now, so the contract between
 * the markup and this file is the set of ids the document hands out —
 * not the `data-emifree-*` attributes the PHP templates use. The ids are
 * the same on all six product pages (EN and DE), because each page is a
 * separate document, so one script serves all of them:
 *
 *   .emifree-product-doc                            the wrapper the theme prints
 *   #emifree-gallery-main                           the large gallery image
 *   img[id^="emifree-thumb-"]                       the thumbnails
 *   .elementor-element[id^="emifree-nav-"]          the section-navigator items
 *   #emifree-back-to-top                            the mobile back-to-top button
 *   #emifree-hero / #emifree-dimensions / …         the sections the navigator targets
 *
 * Everything is feature-guarded: a page without a gallery, a browser
 * without IntersectionObserver, or a reader who asked for reduced motion
 * still gets a working page.
 */
( function () {
	'use strict';

	const emifreeRoot = document.querySelector( '.emifree-product-doc' );

	if ( ! emifreeRoot ) {
		return;
	}

	/* ------------------------------------------------------------------ *
	 * Gallery
	 * ------------------------------------------------------------------ */

	const emifreeMain = emifreeRoot.querySelector( '#emifree-gallery-main' );
	const emifreeThumbs = Array.prototype.slice.call(
		emifreeRoot.querySelectorAll( 'img[id^="emifree-thumb-"]' )
	);

	/**
	 * The largest candidate of a srcset — the full-size file.
	 *
	 * WordPress writes the candidates in no particular order, so the width
	 * descriptor decides, not the position. Falls back to the image's own
	 * `src` when there is no srcset at all.
	 *
	 * @param {HTMLImageElement} img
	 * @return {string} the full-size URL
	 */
	const emifreeFullUrl = ( img ) => {
		const emifreeSrcset = img.getAttribute( 'srcset' ) || '';
		let emifreeBest = '';
		let emifreeBestWidth = -1;

		emifreeSrcset.split( ',' ).forEach( function ( emifreeCandidate ) {
			const emifreeParts = emifreeCandidate.trim().split( /\s+/ );
			if ( ! emifreeParts[ 0 ] ) {
				return;
			}
			const emifreeWidth =
				emifreeParts[ 1 ] && /^\d+w$/.test( emifreeParts[ 1 ] )
					? parseInt( emifreeParts[ 1 ], 10 )
					: 0;
			if ( emifreeWidth > emifreeBestWidth ) {
				emifreeBestWidth = emifreeWidth;
				emifreeBest = emifreeParts[ 0 ];
			}
		} );

		return emifreeBest || img.getAttribute( 'src' ) || '';
	};

	if ( emifreeMain && emifreeThumbs.length > 1 ) {
		const emifreeReducedMotion =
			!! window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

		const emifreeSlides = emifreeThumbs.map( function ( emifreeThumb ) {
			return {
				thumb: emifreeThumb,
				full: emifreeFullUrl( emifreeThumb ),
				srcset: emifreeThumb.getAttribute( 'srcset' ) || '',
				alt: emifreeThumb.getAttribute( 'alt' ) || '',
			};
		} );

		let emifreeIndex = 0;
		let emifreeTimer = null;

		/**
		 * Show one slide.
		 *
		 * @param {number} index
		 */
		const emifreeShow = function ( index ) {
			const emifreeSlide = emifreeSlides[ index ];
			if ( ! emifreeSlide ) {
				return;
			}
			emifreeIndex = index;

			// Fade out, swap the source, fade back in — the document
			// carries the opacity transition on the main image.
			emifreeMain.style.opacity = '0';
			window.setTimeout( function () {
				emifreeMain.src = emifreeSlide.full;
				if ( emifreeSlide.srcset ) {
					emifreeMain.setAttribute( 'srcset', emifreeSlide.srcset );
				}
				emifreeMain.alt = emifreeSlide.alt;
				emifreeMain.style.opacity = '1';
			}, 150 );

			emifreeSlides.forEach( function ( emifreeOther, emifreeOtherIndex ) {
				const emifreeActive = emifreeOtherIndex === index;
				emifreeOther.thumb.setAttribute( 'aria-current', emifreeActive ? 'true' : 'false' );
				emifreeOther.thumb.classList.toggle( 'is-active', emifreeActive );
			} );
		};

		const emifreeStop = function () {
			if ( emifreeTimer === null ) {
				return;
			}
			window.clearInterval( emifreeTimer );
			emifreeTimer = null;
		};

		const emifreeStart = function () {
			if ( emifreeTimer !== null || emifreeReducedMotion ) {
				return;
			}
			emifreeTimer = window.setInterval( function () {
				emifreeShow( ( emifreeIndex + 1 ) % emifreeSlides.length );
			}, 3000 );
		};

		// Button semantics: the thumbnails are bare <img> widgets — an
		// atomic image with a link renders the anchor around the image and
		// the kit styles that wrapper like a blue button — so the keyboard
		// contract is added here instead.
		emifreeSlides.forEach( function ( emifreeSlide, emifreeIndex2 ) {
			const emifreeThumb = emifreeSlide.thumb;

			emifreeThumb.setAttribute( 'role', 'button' );
			emifreeThumb.setAttribute( 'tabindex', '0' );
			if ( ! emifreeThumb.getAttribute( 'aria-label' ) ) {
				emifreeThumb.setAttribute(
					'aria-label',
					emifreeSlide.alt || 'Image ' + ( emifreeIndex2 + 1 )
				);
			}

			const emifreeActivate = function () {
				emifreeShow( emifreeIndex2 );
				emifreeStop();
				emifreeStart();
			};

			emifreeThumb.addEventListener( 'click', emifreeActivate );

			emifreeThumb.addEventListener( 'keydown', function ( emifreeEvent ) {
				if (
					'Enter' !== emifreeEvent.key &&
					' ' !== emifreeEvent.key &&
					'Spacebar' !== emifreeEvent.key
				) {
					return;
				}
				emifreeEvent.preventDefault();
				emifreeActivate();
			} );

			// Pause the rotation while the reader is over a thumbnail.
			emifreeThumb.addEventListener( 'mouseenter', emifreeStop );
			emifreeThumb.addEventListener( 'mouseleave', emifreeStart );
			emifreeThumb.addEventListener( 'focusin', emifreeStop );
			emifreeThumb.addEventListener( 'focusout', emifreeStart );
		} );

		emifreeMain.addEventListener( 'mouseenter', emifreeStop );
		emifreeMain.addEventListener( 'mouseleave', emifreeStart );
		emifreeMain.addEventListener( 'focusin', emifreeStop );
		emifreeMain.addEventListener( 'focusout', emifreeStart );

		// Pause while the gallery is off-screen — the tick would otherwise
		// swap an image nobody is looking at.
		if ( 'IntersectionObserver' in window ) {
			const emifreeGalleryObserver = new IntersectionObserver(
				function ( emifreeEntries ) {
					emifreeEntries.forEach( function ( emifreeEntry ) {
						if ( emifreeEntry.isIntersecting ) {
							emifreeStart();
						} else {
							emifreeStop();
						}
					} );
				},
				{ threshold: 0.25 }
			);
			emifreeGalleryObserver.observe( emifreeMain );
		}

		// Mark the first thumbnail active without re-loading the image the
		// document already shows.
		emifreeSlides.forEach( function ( emifreeSlide, emifreeSlideIndex ) {
			const emifreeActive = 0 === emifreeSlideIndex;
			emifreeSlide.thumb.setAttribute( 'aria-current', emifreeActive ? 'true' : 'false' );
			emifreeSlide.thumb.classList.toggle( 'is-active', emifreeActive );
		} );

		emifreeStart();
	}

	/* ------------------------------------------------------------------ *
	 * Section navigator — the active pill follows the section in view
	 * ------------------------------------------------------------------ */

	// The navigator items are the containers; their label and icon are
	// widgets, which do not carry the `elementor-element` class.
	const emifreeNavItems = Array.prototype.slice.call(
		emifreeRoot.querySelectorAll( '.elementor-element[id^="emifree-nav-"]' )
	);

	if ( emifreeNavItems.length && 'IntersectionObserver' in window ) {
		const emifreeNavBySection = new Map();

		emifreeNavItems.forEach( function ( emifreeItem ) {
			const emifreeSectionId = emifreeItem.id.replace( /^emifree-nav-/, 'emifree-' );
			emifreeNavBySection.set( emifreeSectionId, emifreeItem );
			emifreeItem.setAttribute( 'aria-current', 'false' );
		} );

		const emifreeNavObserver = new IntersectionObserver(
			function ( emifreeEntries ) {
				emifreeEntries.forEach( function ( emifreeEntry ) {
					if ( ! emifreeEntry.isIntersecting ) {
						return;
					}
					const emifreeCurrent = emifreeNavBySection.get( emifreeEntry.target.id );
					if ( ! emifreeCurrent ) {
						return;
					}
					emifreeNavItems.forEach( function ( emifreeItem ) {
						emifreeItem.setAttribute( 'aria-current', 'false' );
					} );
					emifreeCurrent.setAttribute( 'aria-current', 'true' );
				} );
			},
			{ rootMargin: '-40% 0px -55% 0px', threshold: 0 }
		);

		emifreeNavBySection.forEach( function ( emifreeItem, emifreeSectionId ) {
			const emifreeSection = document.getElementById( emifreeSectionId );
			if ( emifreeSection ) {
				emifreeNavObserver.observe( emifreeSection );
			}
		} );
	}

	/* ------------------------------------------------------------------ *
	 * Back-to-top button — revealed once the reader has scrolled past
	 * the hero. The button is hidden on desktop by the document; the
	 * class only drives its opacity and its hit area.
	 * ------------------------------------------------------------------ */

	const emifreeBackToTop = emifreeRoot.querySelector( '#emifree-back-to-top' );

	if ( emifreeBackToTop ) {
		let emifreeTicking = false;

		const emifreeSyncBackToTop = function () {
			if ( window.scrollY > 240 ) {
				emifreeBackToTop.classList.add( 'is-visible' );
			} else {
				emifreeBackToTop.classList.remove( 'is-visible' );
			}
		};

		window.addEventListener(
			'scroll',
			function () {
				if ( emifreeTicking ) {
					return;
				}
				emifreeTicking = true;
				window.requestAnimationFrame( function () {
					emifreeTicking = false;
					emifreeSyncBackToTop();
				} );
			},
			{ passive: true }
		);

		// The reader may have arrived on an anchor further down the page.
		emifreeSyncBackToTop();
	}
} )();
