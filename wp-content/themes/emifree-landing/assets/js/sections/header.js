/**
 * Emifree Header — per-section behaviors.
 *
 *  - Sticky-on-scroll: switch the fixed header's background from
 *    transparent over the hero to white + backdrop blur once the user
 *    scrolls past the hero threshold. This mirrors the React Header's
 *    sticky-on-scroll behavior with a backdrop-blur pill.
 *  - Mobile menu toggle: open/close the mobile dropdown + swap the
 *    hamburger / X icon + set aria-expanded.
 *  - Language selector: open the dropdown, set aria-expanded, swap
 *    the label, and close on outside click.
 *
 * Loaded only when the header is present on the page. See
 * functions.php for enqueue.
 */

(function () {
	'use strict';

	const emifreeHeader = document.getElementById('emifree-header');
	if ( ! emifreeHeader ) {
		return;
	}

	// Subpath metadata — see emifreeSite localize in functions.php. The
	// path-swap math below treats the URL as if WordPress were installed
	// at the document root, then prepends the subpath on the way back
	// out. This keeps the same code working on both root installs
	// (homeSubpath='') and subpath installs (homeSubpath='/wordpress').
	const EMIFREE_HOME_SUBPATH =
		( window.emifreeSite && window.emifreeSite.homeSubpath ) || '';

	function emifreeStripSubpath( path ) {
		if ( EMIFREE_HOME_SUBPATH && path.startsWith( EMIFREE_HOME_SUBPATH ) ) {
			return path.substring( EMIFREE_HOME_SUBPATH.length ) || '/';
		}
		return path;
	}

	function emifreeApplySubpath( path ) {
		if ( ! EMIFREE_HOME_SUBPATH ) {
			return path;
		}
		// Don't double-prepend if the path already includes the subpath
		// (defensive — callers normally pass site-relative paths).
		if ( path.startsWith( EMIFREE_HOME_SUBPATH ) ) {
			return path;
		}
		return EMIFREE_HOME_SUBPATH + path;
	}

	// ---- Sticky-on-scroll: backdrop blur past threshold ----
	// Throttled via requestAnimationFrame so iOS Safari scroll (~60 events
	// per second) doesn't trigger 60 classList mutations per second.
	const emifreeHeaderThreshold = 20;
	let emifreeScrollTicking = false;
	const emifreeOnScroll = () => {
		if ( emifreeScrollTicking ) {
			return;
		}
		emifreeScrollTicking = true;
		requestAnimationFrame( () => {
			emifreeScrollTicking = false;
			if ( window.scrollY > emifreeHeaderThreshold ) {
				emifreeHeader.classList.add( 'bg-white/95', 'backdrop-blur-md', 'shadow-lg' );
				emifreeHeader.classList.remove( 'bg-white' );
			} else {
				emifreeHeader.classList.add( 'bg-white' );
				emifreeHeader.classList.remove( 'bg-white/95', 'backdrop-blur-md', 'shadow-lg' );
			}
		} );
	};
	window.addEventListener( 'scroll', emifreeOnScroll, { passive: true } );

	// ---- The logo always leads to the hero ----
	// The logo's href is the home route, so a click from anywhere else
	// navigates there. From the home route ITSELF the URL does not
	// change, and the browser would leave the visitor exactly where they
	// were — the logo appears to do nothing. Scroll to the top instead,
	// which is the hero.
	const emifreeLogo = document.getElementById( 'emifree-header-logo' );
	if ( emifreeLogo ) {
		emifreeLogo.addEventListener( 'click', ( event ) => {
			const emifreeLink = event.target.closest( 'a' );
			if ( ! emifreeLink ) {
				return;
			}
			let emifreeUrl;
			try {
				emifreeUrl = new URL( emifreeLink.href, window.location.href );
			} catch ( e ) {
				return;
			}
			if ( emifreeUrl.pathname !== window.location.pathname || emifreeUrl.hash ) {
				return;
			}
			event.preventDefault();
			window.scrollTo( { top: 0, behavior: 'smooth' } );
		} );
	}
	// Don't run synchronously — the initial markup already emits the
	// unscrolled state (`bg-white`), so a sync emifreeOnScroll() at
	// scrollY=0 is a no-op classList-wise but still burns a synchronous
	// task in the page-load critical path. Defer to the next frame so
	// the browser paints the unscrolled state once and any class
	// adjustments (page-reload mid-scroll with scrollY > 20) land in
	// their own paint, not the first one.
	requestAnimationFrame( emifreeOnScroll );

	// ---- Mobile menu toggle ----
	const emifreeMobileBtn   = document.getElementById( 'emifree-mobile-menu-btn' );
	const emifreeMobileMenu  = document.getElementById( 'emifree-mobile-menu' );
	const emifreeIconOpen    = document.getElementById( 'emifree-mobile-menu-icon-open' );
	const emifreeIconClose   = document.getElementById( 'emifree-mobile-menu-icon-close' );

	// Single helper for "close the mobile menu", shared by the trigger
	// button's close branch, the Escape handler, the outside-click
	// handler, and the delegated click handler that catches nav-link
	// clicks. Centralizing the four touch-points removes the per-element
	// forEach that previously attached one click listener per anchor
	// inside the menu — relevant for INP because that forEach sat in the
	// same long task as module-load work and the menu typically holds
	// 6-10 anchors.
	function emifreeCloseMobileMenu() {
		emifreeMobileMenu.classList.add( 'hidden' );
		emifreeMobileBtn.setAttribute( 'aria-expanded', 'false' );
		if ( emifreeIconOpen )  emifreeIconOpen.classList.remove( 'hidden' );
		if ( emifreeIconClose ) emifreeIconClose.classList.add( 'hidden' );
	}

	if ( emifreeMobileBtn && emifreeMobileMenu ) {
		emifreeMobileBtn.addEventListener( 'click', () => {
			const emifreeIsOpen = ! emifreeMobileMenu.classList.contains( 'hidden' );
			if ( emifreeIsOpen ) {
				emifreeCloseMobileMenu();
			} else {
				emifreeMobileMenu.classList.remove( 'hidden' );
				emifreeMobileBtn.setAttribute( 'aria-expanded', 'true' );
				if ( emifreeIconOpen )  emifreeIconOpen.classList.add( 'hidden' );
				if ( emifreeIconClose ) emifreeIconClose.classList.remove( 'hidden' );
			}
		} );

		// (Per-element forEach that attached a click listener to every
		// anchor inside the menu is gone — the delegated click handler
		// at the bottom of the file fires emifreeCloseMobileMenu when
		// any matching anchor inside the menu is clicked.)

		// Escape key — close the menu if it's open, return focus to trigger.
		document.addEventListener( 'keydown', ( e ) => {
			if ( e.key !== 'Escape' ) {
				return;
			}
			if ( emifreeMobileMenu.classList.contains( 'hidden' ) ) {
				return;
			}
			emifreeCloseMobileMenu();
			emifreeMobileBtn.focus();
		} );

		// Outside click — close the menu. Excludes clicks on the trigger
		// itself (the trigger has its own toggle handler) and clicks
		// anywhere inside the menu (links, pills, etc.).
		document.addEventListener( 'click', ( e ) => {
			if ( emifreeMobileMenu.classList.contains( 'hidden' ) ) {
				return;
			}
			if ( emifreeMobileBtn.contains( e.target ) ) {
				return;
			}
			if ( emifreeMobileMenu.contains( e.target ) ) {
				return;
			}
			emifreeCloseMobileMenu();
		} );
	}

	// ---- Language selector ----
	const emifreeLangBtn     = document.getElementById( 'emifree-lang-btn' );
	const emifreeLangMenu    = document.getElementById( 'emifree-lang-menu' );
	const emifreeLangLabel   = document.getElementById( 'emifree-lang-label' );

	// Persisted language key in localStorage
	const EMIFREE_LANG_KEY = 'emifree_lang';

	// Detect the current page's URI language in SITE-RELATIVE space
	// (subpath stripped). Returns 'en', 'de', or '' if neither prefix
	// is present (e.g. /impressum/, /privacy/, /terms/).
	//
	// The server-side emifree_get_lang() uses the same URI-first
	// resolution; keeping the JS in sync means the chip stays
	// consistent with the page content the server actually rendered.
	function emifreeDetectUriLang() {
		const emifreePath = emifreeStripSubpath( window.location.pathname );
		if ( emifreePath.startsWith( '/de' ) ) {
			return 'de';
		}
		if ( emifreePath.startsWith( '/en' ) ) {
			return 'en';
		}
		return '';
	}

	function emifreeApplyStoredLang() {
		try {
			let stored = localStorage.getItem( EMIFREE_LANG_KEY );
				// If localStorage is empty, fall back to cookie set on previous selection.
				if ( ! stored ) {
					try {
						const m = document.cookie.match( new RegExp('(?:^|; )' + EMIFREE_LANG_KEY + '=([^;]+)') );
						if ( m && m[1] ) {
							stored = decodeURIComponent( m[1] );
						}
					} catch ( e ) { /* ignore */ }
				}
			if ( stored ) {
				// Normalize code to upper-case label used in UI (EN/DE)
				const code = String( stored ).toUpperCase();
				const codeLower = String( stored ).toLowerCase();

				// Resolve which language the chip should display. The URI
				// is the source of truth for what's on the page: if the
				// user just clicked the logo and landed on /en/, the
				// server rendered the English page and the chip must
				// match. Only fall back to the stored value when the
				// URI is language-agnostic (e.g. /impressum/) — there,
				// the user's stored preference is the only signal we
				// have for which language they were last viewing.
				const emifreeUriLang = emifreeDetectUriLang();
				const emifreeChipCode = emifreeUriLang
					? emifreeUriLang.toUpperCase()
					: code;

				if ( emifreeLangLabel && emifreeLangLabel.textContent !== emifreeChipCode ) {
					// Skip the write when the text matches what's already
					// there. The server-side `emifree_get_lang()` in
					// header.php renders the label with the URI-derived
					// code on first paint, and idle-callback re-applies
					// the same value when the stored pref agrees — that
					// write would re-trigger style invalidation for the
					// surrounding nav even though the value didn't
					// change. Only write when it's a genuine update
					// (different stored pref than the URI rendered).
					emifreeLangLabel.textContent = emifreeChipCode;
				}
				// Update footer links and mobile pills using the stored
				// preference (so legal-page language follows the user's
				// last-chosen language even if they navigated from the
				// other-locale homepage via the logo). The chip and the
				// mobile pill active styling agree on URI-anchored pages;
				// on language-agnostic pages they follow the stored pick.
				emifreeUpdateFooterLegalLinks( code );
				document.querySelectorAll( '.emifree-mobile-lang' ).forEach( ( pill ) => {
					const pillCode = pill.getAttribute( 'data-emifree-mobile-lang' );
					const isActive = pillCode && pillCode.toLowerCase() === codeLower;
					pill.classList.toggle( 'bg-blue-700', isActive );
					pill.classList.toggle( 'text-white', isActive );
					pill.classList.toggle( 'bg-slate-100', ! isActive );
					pill.classList.toggle( 'text-zinc-700', ! isActive );
					pill.classList.toggle( 'hover:bg-slate-200', ! isActive );
				} );
			}
		} catch ( e ) {
			// ignore storage errors
		}
	}

	// Apply stored language during idle time so the initial paint and
	// hero-video bootstrap aren't contended with localStorage reads,
	// document.cookie parsing, and a DOM update across every
	// `.emifree-mobile-lang` pill. The chip inside the URL-anchored
	// pages (e.g. /en/, /de/) is already correct (the server rendered
	// the right code), so deferring does not change the visible first
	// paint for users navigating via the normal locale-prefixed URLs.
	const emifreeScheduleLangApply = ( callback ) => {
		if ( typeof window.requestIdleCallback === 'function' ) {
			window.requestIdleCallback( callback, { timeout: 2000 } );
		} else {
			// Safari/old browsers — defer to the next animation frame
			// and then again to idle time so we still escape the initial
			// paint's critical-path long task.
			requestAnimationFrame( function () {
				requestAnimationFrame( callback );
			} );
		}
	};
	emifreeScheduleLangApply( emifreeApplyStoredLang );

	if ( emifreeLangBtn && emifreeLangMenu ) {
		emifreeLangBtn.addEventListener( 'click', ( e ) => {
			e.stopPropagation();
			const emifreeIsOpen = ! emifreeLangMenu.classList.contains( 'hidden' );
			if ( emifreeIsOpen ) {
				emifreeLangMenu.classList.add( 'hidden' );
				emifreeLangBtn.setAttribute( 'aria-expanded', 'false' );
			} else {
				emifreeLangMenu.classList.remove( 'hidden' );
				emifreeLangBtn.setAttribute( 'aria-expanded', 'true' );
			}
		} );

		// Path-swap helper shared by desktop + mobile language switchers.
		// Returns the URL to navigate to after the user picks a language,
		// or the current pathname if no navigation is needed.
		//
		// All math runs in SITE-RELATIVE space (the WP install subpath
		// is stripped at entry and re-prepended at exit) so the same
		// code works on root installs (subpath='') and subpath installs
		// (subpath='/wordpress').
		//
		// Rules (in site-relative space):
		//   - DE selection: prepend /de/ if not already there. Homepage
		//     paths (/, /en, /en/) all map to /de/.
		//   - EN selection: strip /de/ prefix to land on the EN equivalent.
		//     Homepage paths (/, /en, /en/) all map to /en/. EN selection
		//     on a non-homepage path (e.g. /impressum/) is a no-op since
		//     /en/{slug}/ siblings don't ship yet.
		//
		// Knowledge hub exception: the DE hub slug is "wissen" and the
		// EN hub slug is "knowledge" — they don't share a single path
		// stem, so a naive "/de/{path}" → "/{path}" swap would land on
		// /wissen/... instead of /en/knowledge/... and 404. Detect the
		// Knowledge stem on either side and remap explicitly. Tool slugs
		// inside the hub (e.g. ductulator) stay the same word across
		// languages — only the language-prefixed hub stem swaps.
		//
		// Air-pressure-loss calculator exception: the calculator also
		// has distinct EN/DE slugs (air-pressure-loss-calculator vs.
		// luftdruckverlust-rechner) outside the Knowledge hub. Standalone
		// routes: /air-pressure-loss-calculator/ (EN) and
		// /de/luftdruckverlust-rechner/ (DE). Remap either direction
		// explicitly so toggling the switcher on the tool lands on the
		// correct localized URL.
		function emifreeComputeLangTarget( code ) {
				const emifreeLangLower = String( code ).toLowerCase();
				const emifreeCurSite   = emifreeStripSubpath( window.location.pathname );
				const emifreeIsHome    = '/' === emifreeCurSite
					|| '/en' === emifreeCurSite
					|| '/en/' === emifreeCurSite
					|| '/es' === emifreeCurSite
					|| '/es/' === emifreeCurSite;

				// The three trees' hub stems. The knowledge hub and the
				// products hub each have their own slug per language, and
				// the sub-page slugs differ too — so a remap needs both
				// the stem and the slug, and both are per language.
				const emifreeKnowledgeHubs = {
					en: '/en/knowledge',
					de: '/de/wissen',
					es: '/es/conocimiento',
				};
				const emifreeProductHubs = {
					en: '/en/products',
					de: '/de/produkte',
					es: '/es/productos',
				};
				// Knowledge-subsection slug remap — must run BEFORE the
				// generic Knowledge-hub tail-preserving remap below,
				// because a few sub-page slugs differ across languages:
				//
				//   Insights   → de=insights,  en=insights, es=perspectivas
				//   About      → de=ueber-uns, en=about,    es=sobre-nosotros
				//   Downloads  → de=downloads, en=downloads, es=descargas
				//   Tools      → de=tools,     en=tools,    es=calculadoras
				//   HEPA filter → de=hepa-filter-cnc-industrielle-werkstaetten,
				//                 en=hepa-filters-cnc-industrial-workshops,
				//                 es=filtros-hepa-cnc-talleres-industriales
				//
				// The DE "ueber-uns" alias was chosen (instead of
				// "uber-uns") for ASCII safety in analytics share
				// strings and PDF filenames; the EN slug stays plain
				// "about" because there's no encoding benefit on the EN
				// side. The Spanish slugs are the classic's own
				// (/es/conocimiento/… — see inc/sitemap.php there).
				// Without this remap the generic hub remap would
				// land toggling users on /en/knowledge/ueber-uns/ or
				// /de/wissen/about/, neither of which exists (both fall
				// through to the homepage, which the user perceives as
				// "the language switcher is broken").
				//
				// The HEPA pair follows the same pattern: both slugs are
				// full translations (not ASCII aliases) because the EN
				// source already includes the friendly plural
				// "filters / industrial / workshops" and the DE side
				// is the equivalent "filter / industrielle /
				// werkstaetten".
				//
				// The tables are per TARGET language: the key is the
				// slug as it stands in the tree the user is leaving,
				// the value is that page's slug in the tree they are
				// going to. A slug the target language shares with the
				// current one maps to itself.
				const emifreeKnowledgeSlugMap = {
					en: {
						'insights': 'insights', 'perspectivas': 'insights',
						'ueber-uns': 'about', 'sobre-nosotros': 'about',
						'downloads': 'downloads', 'descargas': 'downloads',
						'tools': 'tools', 'calculadoras': 'tools',
						'hepa-filter-cnc-industrielle-werkstaetten': 'hepa-filters-cnc-industrial-workshops',
						'filtros-hepa-cnc-talleres-industriales': 'hepa-filters-cnc-industrial-workshops',
					},
					de: {
						'insights': 'insights', 'perspectivas': 'insights',
						'about': 'ueber-uns', 'sobre-nosotros': 'ueber-uns',
						'downloads': 'downloads', 'descargas': 'downloads',
						'tools': 'tools', 'calculadoras': 'tools',
						'hepa-filters-cnc-industrial-workshops': 'hepa-filter-cnc-industrielle-werkstaetten',
						'filtros-hepa-cnc-talleres-industriales': 'hepa-filter-cnc-industrielle-werkstaetten',
					},
					es: {
						'insights': 'perspectivas',
						'about': 'sobre-nosotros', 'ueber-uns': 'sobre-nosotros',
						'downloads': 'descargas',
						'tools': 'calculadoras',
						'hepa-filters-cnc-industrial-workshops': 'filtros-hepa-cnc-talleres-industriales',
						'hepa-filter-cnc-industrielle-werkstaetten': 'filtros-hepa-cnc-talleres-industriales',
						'ductulator': 'calculadora-conductos',
						'air-pressure-loss-calculator': 'calculadora-perdida-presion',
					},
				};
				function emifreeMapKnowledgeSlug( slug, targetLang ) {
					const emifreeTable = emifreeKnowledgeSlugMap[ targetLang ];
					if ( ! emifreeTable ) {
						return slug;
					}
					return Object.prototype.hasOwnProperty.call( emifreeTable, slug )
						? emifreeTable[ slug ]
						: slug;
				}
				function emifreeMatchHubSlug( site, hubStem ) {
					// Returns the slug (or '' for the hub root), or null
					// if site doesn't start with hubStem. Matches
					// /hubStem, /hubStem/, /hubStem/{slug}, /hubStem/{slug}/.
					if ( ! site.startsWith( hubStem ) ) {
						return null;
					}
					let rest = site.substring( hubStem.length );
					if ( rest === '' || rest === '/' ) {
						return '';
					}
					if ( rest.charAt( 0 ) !== '/' ) {
						return null;
					}
					rest = rest.substring( 1 );
					const slash = rest.indexOf( '/' );
					const slug  = ( -1 === slash ) ? rest : rest.substring( 0, slash );
					const tail  = ( -1 === slash ) ? '' : rest.substring( slash );
					if ( tail !== '' && tail !== '/' ) {
						return null;
					}
					return slug;
				}
				// Knowledge-hub remap — must run before the generic /de/* branch
				// below because the DE, EN and ES hub stems differ. The
				// current tree's stem and the target's stem both come from
				// the tables, so any pair of languages remaps.
				const emifreeKnowledgeTarget = emifreeKnowledgeHubs[ emifreeLangLower ] || emifreeKnowledgeHubs.en;
				for ( const emifreeStem of Object.values( emifreeKnowledgeHubs ) ) {
					if ( ! emifreeCurSite.startsWith( emifreeStem ) ) {
						continue;
					}
					const emifreeSlug = emifreeMatchHubSlug( emifreeCurSite, emifreeStem );
					if ( null === emifreeSlug ) {
						// Unknown nested path under the hub — fall
						// through to the generic remap rather than
						// dropping the user on the homepage.
						continue;
					}
					const emifreeMapped = emifreeMapKnowledgeSlug( emifreeSlug, emifreeLangLower );
					return emifreeApplySubpath( emifreeKnowledgeTarget + ( emifreeMapped ? '/' + emifreeMapped : '' ) + '/' );
				}
				// Calculator tool remap — distinct standalone slugs (no
				// shared stem), so the generic /de/* branch below would
				// land on /de/air-pressure-loss-calculator/ (404) instead of
				// /de/luftdruckverlust-rechner/. Handle exact matches only;
				// hub-scoped /en/knowledge/air-pressure-loss-calculator/ is
				// out of scope (no DE hub counterpart currently ships).
				//
				// The Spanish tree keeps both calculators INSIDE its
				// knowledge hub (/es/conocimiento/calculadora-… — the
				// classic's own scheme), so the Spanish pair is remapped
				// against the hub's slug table above rather than here.
				if ( '/air-pressure-loss-calculator' === emifreeCurSite
					|| '/air-pressure-loss-calculator/' === emifreeCurSite ) {
					if ( 'es' === emifreeLangLower ) {
						return emifreeApplySubpath( '/es/conocimiento/calculadora-perdida-presion/' );
					}
					return emifreeApplySubpath( '/de/luftdruckverlust-rechner/' );
				}
				if ( '/de/luftdruckverlust-rechner' === emifreeCurSite
					|| '/de/luftdruckverlust-rechner/' === emifreeCurSite ) {
					if ( 'es' === emifreeLangLower ) {
						return emifreeApplySubpath( '/es/conocimiento/calculadora-perdida-presion/' );
					}
					return emifreeApplySubpath( '/air-pressure-loss-calculator/' );
				}
				// Products hub remap — the per-product landing pages
				// also have asymmetric stems (products vs produkte) AND
				// asymmetric slugs (mechanical vs mechanische-filtration).
				// Without this remap, toggling the switcher on
				// /en/products/mechanical/ → /de would land on
				// /de/en/products/mechanical/ (404), and toggling on
				// /de/produkte/mechanische-filtration/ → /en would
				// land on /produkte/mechanische-filtration/ (404,
				// no /en/ prefix).
				//
				// The map is bidirectional: looking up the current
				// slug returns the opposite-language counterpart, and
				// the surrounding hub-stem remap below places it
				// under the right language's hub. Electrostatic and
				// Dust can be added here when those pages ship — for
				// now only mechanical is live (the other two product
				// cards on the home page still link to bare
				// /products/{slug}/ URLs that 404).
				const emifreeProductSlugMap = {
					en: {
						'mechanische-filtration': 'mechanical',
						'elektrostatische-filtration': 'electrostatic',
						'entstaubung': 'dust',
						'filtracion-mecanica': 'mechanical',
						'filtracion-electrostatica': 'electrostatic',
						'filtracion-polvos': 'dust',
					},
					de: {
						'mechanical': 'mechanische-filtration',
						'electrostatic': 'elektrostatische-filtration',
						'dust': 'entstaubung',
						'filtracion-mecanica': 'mechanische-filtration',
						'filtracion-electrostatica': 'elektrostatische-filtration',
						'filtracion-polvos': 'entstaubung',
					},
					es: {
						'mechanical': 'filtracion-mecanica',
						'electrostatic': 'filtracion-electrostatica',
						'dust': 'filtracion-polvos',
						'mechanische-filtration': 'filtracion-mecanica',
						'elektrostatische-filtration': 'filtracion-electrostatica',
						'entstaubung': 'filtracion-polvos',
					},
				};
				function emifreeMapProductSlug( slug, targetLang ) {
					const emifreeTable = emifreeProductSlugMap[ targetLang ];
					if ( ! emifreeTable ) {
						return slug;
					}
					return Object.prototype.hasOwnProperty.call( emifreeTable, slug )
						? emifreeTable[ slug ]
						: slug;
				}
				const emifreeProductTarget = emifreeProductHubs[ emifreeLangLower ] || emifreeProductHubs.en;
				for ( const emifreeStem of Object.values( emifreeProductHubs ) ) {
					if ( ! emifreeCurSite.startsWith( emifreeStem ) ) {
						continue;
					}
					const emifreeSlug = emifreeMatchHubSlug( emifreeCurSite, emifreeStem );
					if ( null === emifreeSlug ) {
						continue;
					}
					const emifreeMapped = emifreeMapProductSlug( emifreeSlug, emifreeLangLower );
					return emifreeApplySubpath( emifreeProductTarget + ( emifreeMapped ? '/' + emifreeMapped : '' ) + '/' );
				}
				// The path with the current language's prefix removed, so it
				// can be mounted under the target language's tree. Only the
				// prefix that is actually there is removed: the EN tree
				// keeps its legal pages at the root (/impressum/), so a
				// path that carries no prefix stays as it is.
				function emifreeRelativePath( site ) {
					for ( const emifreeLang of [ 'de', 'en', 'es' ] ) {
						if ( site === '/' + emifreeLang || site === '/' + emifreeLang + '/' ) {
							return '/';
						}
						if ( site.startsWith( '/' + emifreeLang + '/' ) ) {
							return site.substring( emifreeLang.length + 1 );
						}
					}
					return site;
				}
				if ( 'de' === emifreeLangLower ) {
					if ( emifreeCurSite.startsWith( '/de' ) ) {
						return emifreeApplySubpath( emifreeCurSite );
					}
					return emifreeApplySubpath( '/de' + ( emifreeIsHome ? '/' : emifreeCurSite ) );
				}
				if ( 'es' === emifreeLangLower ) {
					if ( emifreeCurSite.startsWith( '/es' ) ) {
						return emifreeApplySubpath( emifreeCurSite );
					}
					// The Spanish tree prefixes its routes, as the classic
					// does (/es/productos/…, /es/conocimiento/…), so the
					// current path is mounted under /es.
					return emifreeApplySubpath( '/es' + emifreeRelativePath( emifreeCurSite ) );
				}
				if ( 'en' === emifreeLangLower ) {
					if ( emifreeCurSite.startsWith( '/de' ) ) {
						// Homepage case: /de or /de/ → /en/. The bare replace
						// below would yield "/" which 301s back to /de/ via
						// emifree_maybe_redirect_home_to_de(), so we have to
						// short-circuit explicitly here.
						if ( '/de' === emifreeCurSite || '/de/' === emifreeCurSite ) {
							return emifreeApplySubpath( '/en/' );
						}
						// Non-homepage /de/* route — strip the /de prefix to
						// land on the EN equivalent (e.g. /de/impressum/ →
						// /impressum/). Slugs without an EN counterpart
						// (e.g. /de/datenschutz/, /de/agb/) will hit a 404
						// until /en/{slug}/ siblings ship.
						return emifreeApplySubpath( emifreeCurSite.replace( /^\/de/, '' ) );
					}
					if ( emifreeCurSite.startsWith( '/es' ) ) {
						// The Spanish tree is prefixed throughout, so the
						// English counterpart of /es/… is the same path
						// without the /es prefix.
						if ( '/es' === emifreeCurSite || '/es/' === emifreeCurSite ) {
							return emifreeApplySubpath( '/en/' );
						}
						return emifreeApplySubpath( emifreeCurSite.replace( /^\/es/, '' ) );
					}
					if ( emifreeIsHome ) {
						return emifreeApplySubpath( '/en/' );
					}
					return emifreeApplySubpath( emifreeCurSite ); // no-op: no /en/{slug}/ sibling yet
				}
				return emifreeApplySubpath( emifreeCurSite );
			}

		emifreeLangMenu.querySelectorAll( '.emifree-lang-option' ).forEach( ( btn ) => {
			btn.addEventListener( 'click', () => {
				const emifreeCode = btn.getAttribute( 'data-lang' );
				if ( emifreeLangLabel && emifreeCode ) {
					emifreeLangLabel.textContent = emifreeCode;
				}
					// Persist and update footer links to the selected language
					try { localStorage.setItem( EMIFREE_LANG_KEY, String( emifreeCode ).toLowerCase() ); } catch ( e ) {}
					try { document.cookie = EMIFREE_LANG_KEY + '=' + encodeURIComponent( String( emifreeCode ).toLowerCase() ) + '; path=/; max-age=' + (60*60*24*30); } catch ( e ) {}
					emifreeUpdateFooterLegalLinks( emifreeCode );
				emifreeLangMenu.classList.add( 'hidden' );
				emifreeLangBtn.setAttribute( 'aria-expanded', 'false' );

				const emifreeTargetPath = emifreeComputeLangTarget( emifreeCode );
				if ( emifreeTargetPath !== window.location.pathname ) {
					window.location.href = emifreeTargetPath;
				}
			} );
		} );

			// Update footer legal links to match selected language
			function emifreeUpdateFooterLegalLinks( code ) {
				if ( ! code ) {
					return;
				}
				const emifreeLang = String( code ).toLowerCase();
				const emifreeTarget = document.querySelectorAll( '.emifree-legal-link' );
				emifreeTarget.forEach( ( el ) => {
					const hrefEn = el.dataset.hrefEn;
					const hrefDe = el.dataset.hrefDe;
					const hrefEs = el.dataset.hrefEs;
					if ( ! hrefEn || ! hrefDe ) {
						return;
					}
					if ( 'de' === emifreeLang ) {
						el.setAttribute( 'href', hrefDe );
					} else if ( 'es' === emifreeLang && hrefEs ) {
						el.setAttribute( 'href', hrefEs );
					} else {
						el.setAttribute( 'href', hrefEn );
					}
				} );
			}

		// Mobile menu language pills — visually highlight the active pill,
		// sync the desktop label, persist the choice, and navigate to the
		// equivalent page in the chosen language (same path-swap helper as
		// the desktop dropdown). The mobile menu is also closed before
		// navigating so it doesn't flash open on slow networks.
		document.querySelectorAll( '.emifree-mobile-lang' ).forEach( ( emifreePill ) => {
			emifreePill.addEventListener( 'click', ( e ) => {
				e.preventDefault();
				const emifreeCode = emifreePill.getAttribute( 'data-emifree-mobile-lang' );
				if ( ! emifreeCode ) {
					return;
				}
				document.querySelectorAll( '.emifree-mobile-lang' ).forEach( ( emifreeOther ) => {
					const emifreeIsActive = emifreeOther === emifreePill;
					emifreeOther.classList.toggle( 'bg-blue-700', emifreeIsActive );
					emifreeOther.classList.toggle( 'text-white', emifreeIsActive );
					emifreeOther.classList.toggle( 'bg-slate-100', ! emifreeIsActive );
					emifreeOther.classList.toggle( 'text-zinc-700', ! emifreeIsActive );
					emifreeOther.classList.toggle( 'hover:bg-slate-200', ! emifreeIsActive );
				} );
				if ( emifreeLangLabel ) {
					emifreeLangLabel.textContent = emifreeCode;
				}
					// Persist and update footer links to the selected language
					try { localStorage.setItem( EMIFREE_LANG_KEY, String( emifreeCode ).toLowerCase() ); } catch ( e ) {}
					try { document.cookie = EMIFREE_LANG_KEY + '=' + encodeURIComponent( String( emifreeCode ).toLowerCase() ) + '; path=/; max-age=' + (60*60*24*30); } catch ( e ) {}
					emifreeUpdateFooterLegalLinks( emifreeCode );

					const emifreeTargetPath = emifreeComputeLangTarget( emifreeCode );
					if ( emifreeTargetPath !== window.location.pathname ) {
						// Close the mobile menu before navigating.
						if ( emifreeMobileMenu ) {
							emifreeMobileMenu.classList.add( 'hidden' );
						}
						if ( emifreeMobileBtn ) {
							emifreeMobileBtn.setAttribute( 'aria-expanded', 'false' );
							if ( emifreeIconOpen )  emifreeIconOpen.classList.remove( 'hidden' );
							if ( emifreeIconClose ) emifreeIconClose.classList.add( 'hidden' );
						}
						window.location.href = emifreeTargetPath;
					}
			} );
		} );

		// Close on outside click
		document.addEventListener( 'click', () => {
			emifreeLangMenu.classList.add( 'hidden' );
			emifreeLangBtn.setAttribute( 'aria-expanded', 'false' );
		} );
	}

	// ---- Hero CTAs ----
	//
	// The previous layout shipped a single button (id="emifree-hero-cta")
	// that this handler clicked into a scroll to #technology-eco-air.
	// The current hero is built from two <a href> anchors instead:
	//   - href="#contact"   — the dominant "Contact Us!" button
	//   - href="#technology" — the quiet underlined tech-link
	// Both are picked up by the generic anchor smooth-scroll handler
	// below, so no per-button JS is needed. The dedicated click handler
	// is removed; if a future hero CTA needs a non-href target (a modal,
	// an external URL, an arbitrary JS scroll), reintroduce a single
	// targeted handler here rather than rebuilding the per-button logic.

	// ---- Smooth scroll for in-page anchors (header nav, footer links) ----
	// Handles three href shapes uniformly:
	//   "#anchor"            in-page fragment (e.g. on /)
	//   "/#anchor"           absolute path + fragment (the canonical
	//                        shape used by header nav data so that
	//                        clicks work cross-page from /impressum/,
	//                        /privacy/, /terms/ — see inc/nav.php).
	// For /#anchor, only preventDefault + smooth-scroll if we're
	// already on the same path; otherwise let the browser navigate.
	// The same-path check covers both / and /de/ so a click on
	// /de/#products from /de/ still scrolls in place (no full reload).
	// Delegate smooth-scroll + mobile-menu-close to a single document-level
	// listener. The previous forEach attached one listener per matching
	// anchor — 12+ listeners on the homepage alone, and each `addEventListener`
	// sat inside the same long task as module load. A single delegated
	// listener walks the DOM once on click (via .closest()) and runs the
	// same handler, with the mobile-menu close folded in so we don't need
	// a second per-anchor forEach just to flip `aria-expanded`.

	// WordPress wraps the live-preview UI in an iframe whose URL has
	// preview markers (and whose window.location.pathname is the
	// rendered page, not /wp-admin/customize.php — that's the parent,
	// not the iframe). The same-path check below uses pathname to
	// decide whether to scroll in place vs. let the browser navigate
	// cross-page, and several older preview URL patterns (only
	// ?preview=1, etc.) used a hash instead of query string. The
	// detection below covers every URL shape WP actually uses across
	// versions 4.x–6.x, and also catches iframe / admin contexts as a
	// belt-and-suspenders net.
	function emifreeIsPreviewFrame() {
		try {
			const search = window.location.search || '';
			const hash   = window.location.hash || '';
			const path   = window.location.pathname || '';
			// Query-string markers used by WP preview iframes across
			// versions: query them as one combined string so a marker
			// written into either side (rare; some legacy customizer
			// previews put ?wp_customize on the hash) is still caught.
			//   wp_preview_theme          (5.5+ theme preview iframe)
			//   wp_customize              (customizer legacy)
			//   customize                 (older customizer generic)
			//   customize_theme           (customizer older form)
			//   customize_changeset_uuid  (customizer changeset flow)
			//   customize_autosaved       (autosaved draft flow)
			//   preview / preview_id      (post + template preview)
			const combined = search + ( search || hash ? '#' : '' ) + hash.replace( /^#/, '' );
			if (/(?:^|[&#?])(?:wp_preview_theme|wp_customize|customize(?:_theme|_changeset_uuid|_autosaved|)|preview(?:=|_id))=/.test( combined )) {
				return true;
			}
			// Customizer / theme-preview admin pages the parent loader
			// uses. JS running in any of these is in a preview context
			// even if the iframe URL markers above were stripped on the
			// way in (some WP plugins rewrite preview URLs to clean up
			// tracking params).
			if (/\/wp-admin\/(?:customize|theme-install|theme-preview)\.php/.test( path )) {
				return true;
			}
			// Any iframe context at all — the only legitimate reason for
			// this theme to be framed is the WP customizer preview.
			// Cross-origin parents throw on .parent access; swallow.
			try {
				if ( window.parent && window.parent !== window ) {
					return true;
				}
			} catch ( crossErr ) { /* cross-origin: treat as not previewed */ }
		} catch ( err ) {
			return false;
		}
		return false;
	}
	const emifreeIsPreview = emifreeIsPreviewFrame();

	document.addEventListener( 'click', function ( e ) {
		const emifreeAnchor = e.target.closest(
			'a[href^="#"], a[href^="/#"], a[href^="/de/#"], a[href^="/en/#"], a[href*="emifree.com/"][href*="#"]'
		);
		if ( ! emifreeAnchor ) {
			return;
		}
		const emifreeHref = emifreeAnchor.getAttribute( 'href' );
		if ( ! emifreeHref || emifreeHref === '#' ) {
			return;
		}
		// Strip leading slashes AND any /en/ or /de/ prefix so we end
		// up with just the fragment. /en/#applications → #applications,
		// /de/#products → #products, /#contact → #contact.
		let emifreeFragment = emifreeHref.replace( /^\/+/, '' ).replace( /^(en|de)\//, '' );
		if ( ! emifreeFragment.startsWith( '#' ) ) {
			return;
		}
		// For absolute-path anchors (e.g. /de/#products, /en/#applications),
		// only smooth-scroll if we're already on the same page. If we are
		// not, let the browser do a full navigation to the path + fragment.
		// The same-path check runs in SITE-RELATIVE space (subpath
		// stripped) so it works on both root installs and subpath
		// installs like /wordpress/. SKIP entirely inside WP preview
		// iframes — see emifreeIsPreviewFrame() above — because some
		// preview URLs report a wrapper-style pathname that never
		// matches a canonical /, /en/, or /de/ path.
		if ( emifreeHref.startsWith( '/' ) && ! emifreeIsPreview ) {
			const emifreePath    = emifreeStripSubpath( window.location.pathname ).replace( /\/$/, '' );
			let emifreeHrefPath  = emifreeHref.split( '#' )[ 0 ].replace( /\/$/, '' ) || '/';
			emifreeHrefPath      = emifreeStripSubpath( emifreeHrefPath );
			const emifreeSamePath = emifreePath === emifreeHrefPath;
			if ( ! emifreeSamePath ) {
				return;
			}
		}
		const emifreeTarget = document.querySelector( emifreeFragment );
		if ( emifreeTarget ) {
			e.preventDefault();
			const emifreeOffset = ( emifreeHeader ? emifreeHeader.offsetHeight : 64 ) + 8;
			const emifreeTop = emifreeTarget.getBoundingClientRect().top + window.pageYOffset - emifreeOffset;
			window.scrollTo( { top: emifreeTop, behavior: 'smooth' } );
			// Inside the WP customizer preview iframe, syncing the
			// fragment is what keeps the parent's URL bar and preview
			// state in lockstep with the iframe's scroll position. We
			// can't update history (the parent owns that), so post a
			// message that the WP customizer's previewer picks up via
			// its own listener. Falls back silently if no parent is
			// listening (e.g. on the live site) — no UX cost.
			if ( emifreeIsPreview ) {
				try {
					window.parent.postMessage(
						JSON.stringify( {
							type: 'emifree-preview-scroll',
							href: emifreeHref,
							fragment: emifreeFragment,
							path: window.location.pathname,
						} ),
						'*'
					);
				} catch ( msgErr ) { /* cross-origin parent: skip */ }
			}
		}
		// Close the mobile menu on the same event. Only fires when the
		// anchor is inside the menu — links in the header (which sit
		// outside the menu by structure) leave the menu untouched, and
		// the outside-click handler above already handles true outside
		// clicks. The mobile menu is null-detected by the existence
		// check in the IIFE; this branch is inert if the menu isn't
		// present on the page.
		if (
			emifreeMobileBtn && emifreeMobileMenu
			&& ! emifreeMobileMenu.classList.contains( 'hidden' )
			&& emifreeMobileMenu.contains( emifreeAnchor )
		) {
			emifreeCloseMobileMenu();
		}
	} );
})();