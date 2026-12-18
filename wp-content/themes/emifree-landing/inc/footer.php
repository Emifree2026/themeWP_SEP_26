<?php
/**
 * Footer link data + helpers, single source of truth for the Footer.
 *
 * Mirrors src/components/Footer.jsx post-cleanup state. Three columns:
 * Company (Blog, Contact), Resources (Case Studies), Legal (Impressum,
 * Privacy Policy, General Terms).
 *
 * In-page anchors are stored as full path + fragment (`/#contact`,
 * `/#knowledge`) so they work cross-page from non-homepage routes
 * (e.g. /impressum/, /privacy/, /terms/). The smooth-scroll handler in
 * header.js matches both `#anchor` and `/#anchor` and only intercepts
 * the latter when the user is already on the same path; otherwise
 * the browser performs a full navigation to the homepage.
 *
 * Language-aware: when the request URI starts with `/de/`, the
 * Company / Resources column headers + the Blog / Contact /
 * Case Studies labels come back in German and the in-page hrefs are
 * prefixed with `/de/` so a user who selected German stays on
 * German after clicking any footer link. The Legal column has its
 * own dispatcher (cookie-based, name_en/name_de + href_en/href_de)
 * that's untouched here.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'emifree_footer_links' ) ) :
	function emifree_footer_links() {
		// Path-based detection (same reasoning as inc/nav.php, the
		// request URI is the source of truth for which page was rendered,
		// not the cookie which can be stale), plus the page's own language
		// meta for the pages whose German slugs carry no /de prefix.
		$emifree_lang = emifree_route_language();

		if ( 'es' === $emifree_lang ) {
			// The classic's Spanish footer (inc/footer.php). The Spanish
			// URL scheme is its own — /es/conocimiento/…, not a prefix on
			// the English slug.
			return array(
				'Empresa'  => array(
					array( 'name' => 'Blog',     'href' => home_url( '/es/blog/' ) ),
					array( 'name' => 'Contacto', 'href' => home_url( '/es/#contact' ) ),
				),
				'Recursos' => array(
					array( 'name' => 'Calculadora de dimensionamiento de conductos', 'href' => home_url( '/es/conocimiento/calculadora-conductos/' ) ),
					array( 'name' => 'Calculadora de pérdida de presión',             'href' => home_url( '/es/conocimiento/calculadora-perdida-presion/' ) ),
					array( 'name' => 'Sobre nosotros', 'href' => home_url( '/es/conocimiento/sobre-nosotros/' ) ),
					array( 'name' => 'Descargas',      'href' => home_url( '/es/conocimiento/descargas/' ) ),
				),
				'Legal'    => array(
					array( 'name_en' => 'Imprint',              'name_de' => 'Impressum',              'name_es' => 'Aviso legal',             'href_en' => home_url( '/impressum/' ),          'href_de' => home_url( '/de/impressum/' ),   'href_es' => home_url( '/es/aviso-legal/' ) ),
					array( 'name_en' => 'Privacy Policy',       'name_de' => 'Datenschutz',            'name_es' => 'Privacidad',              'href_en' => home_url( '/privacy/' ),            'href_de' => home_url( '/de/datenschutz/' ), 'href_es' => home_url( '/es/privacidad/' ) ),
					array( 'name_en' => 'General Terms (GTC)',  'name_de' => 'AGB',                    'name_es' => 'Términos y condiciones', 'href_en' => home_url( '/terms/' ),              'href_de' => home_url( '/de/agb/' ),        'href_es' => home_url( '/es/terminos/' ) ),
					array(
						'name_en' => 'Cookie settings',
						'name_de' => 'Cookie-Einstellungen',
						'name_es' => 'Configuración de cookies',
						'href_en' => '#',
						'href_de' => '#',
						'href_es' => '#',
						'onclick' => "if (window.silktideConsentManager && typeof window.silktideConsentManager.getInstance === 'function') { var inst = window.silktideConsentManager.getInstance(); if (inst && typeof inst.toggleModal === 'function') { inst.toggleModal(true); } } return false;",
					),
				),
			);
		}

		if ( 'de' === $emifree_lang ) {
			return array(
				'Unternehmen' => array(
					// home_url() preserves the WP install subpath on subpath
					// installs (e.g. /wordpress/de/...). A bare '/de/...'
					// href would drop the subpath on click and 404.
					array( 'name' => 'Blog',    'href' => home_url( '/de/blog/' ) ),
					array( 'name' => 'Kontakt', 'href' => home_url( '/de/#contact' ) ),
				),
				'Ressourcen' => array(
					// Mirrors the two tools listed on the Wissen hub
					// (/de/wissen/). Keeps German users on German routes
					// after clicking a footer link.
					array( 'name' => 'Kanalrechner',                'href' => home_url( '/de/wissen/ductulator/' ) ),
					array( 'name' => 'Luftdruckverlust-Rechner',    'href' => home_url( '/de/luftdruckverlust-rechner/' ) ),
					// About / Downloads now have their own crawlable
					// sub-pages (built in the September 2026 Knowledge
					// subsection URL refactor, see page-knowledge-*.php).
					// Earlier versions pointed these at the in-page
					// /#knowledge anchor, which (a) didn't navigate when
					// JS was off and (b) sent users to the homepage's
					// tab section instead of the dedicated sub-page.
					array( 'name' => 'Über uns',                    'href' => home_url( '/de/wissen/ueber-uns/' ) ),
					array( 'name' => 'Downloads',                   'href' => home_url( '/de/wissen/downloads/' ) ),
				),
				'Legal'      => array(
					array( 'name_en' => 'Imprint',              'name_de' => 'Impressum',            'href_en' => home_url( '/impressum/' ),     'href_de' => home_url( '/de/impressum/' ) ),
					array( 'name_en' => 'Privacy Policy',       'name_de' => 'Datenschutz',          'href_en' => home_url( '/privacy/' ),       'href_de' => home_url( '/de/datenschutz/' ) ),
					array( 'name_en' => 'General Terms (GTC)',  'name_de' => 'AGB',                  'href_en' => home_url( '/terms/' ),         'href_de' => home_url( '/de/agb/' ) ),
					// Opens the Silktide preferences modal (added with the
					// Cookiebot → Silktide swap, see inc/consent.php). href_* is
					// '#' so a noscript user still gets a clickable target; the
					// JS onclick cancels navigation and shows the modal instead.
					//
					// Silktide v2.0.1 public API: window.silktideConsentManager
					//   exposes init / update / getInstance / resetConsent only.
					//   showPreferences() was assumed in the original writeup
					//   but is not part of the published surface, so the click
					//   silently no-op'd. The supported way to reopen the
					//   preferences modal is getInstance().toggleModal(true).
					array(
						'name_en' => 'Cookie settings',
						'name_de' => 'Cookie-Einstellungen',
						'href_en' => '#',
						'href_de' => '#',
						'onclick' => "if (window.silktideConsentManager && typeof window.silktideConsentManager.getInstance === 'function') { var inst = window.silktideConsentManager.getInstance(); if (inst && typeof inst.toggleModal === 'function') { inst.toggleModal(true); } } return false;",
					),
				),
			);
		}

		return array(
			'Company'   => array(
				// See note above, home_url() preserves the WP install
				// subpath on subpath installs.
				array( 'name' => 'Blog',    'href' => home_url( '/blog/' ) ),
				array( 'name' => 'Contact', 'href' => home_url( '/#contact' ) ),
			),
			'Resources' => array(
				// Mirrors the two tools listed on the Knowledge hub
				// (/en/knowledge/). Was a single stale 'Case Studies'
				// link to /#knowledge, which (a) duplicated the in-page
				// anchor on the homepage and (b) didn't take the user
				// to the actual hub or any individual tool.
				array( 'name' => 'Duct Sizing Calculator',     'href' => home_url( '/en/knowledge/ductulator/' ) ),
				array( 'name' => 'Air Pressure Loss Calculator', 'href' => home_url( '/air-pressure-loss-calculator/' ) ),
				// About / Downloads now have their own crawlable
				// sub-pages (built in the September 2026 Knowledge
				// subsection URL refactor, see page-knowledge-*.php).
				// Earlier versions pointed these at the in-page
				// /#knowledge anchor, which (a) didn't navigate when
				// JS was off and (b) sent users to the homepage's
				// tab section instead of the dedicated sub-page.
				array( 'name' => 'About Us',                   'href' => home_url( '/en/knowledge/about/' ) ),
				array( 'name' => 'Downloads',                  'href' => home_url( '/en/knowledge/downloads/' ) ),
			),
			    'Legal'     => array(
				    array( 'name_en' => 'Imprint',              'name_de' => 'Impressum',            'href_en' => home_url( '/impressum/' ),     'href_de' => home_url( '/de/impressum/' ) ),
				    array( 'name_en' => 'Privacy Policy',       'name_de' => 'Datenschutz',          'href_en' => home_url( '/privacy/' ),       'href_de' => home_url( '/de/datenschutz/' ) ),
				    array( 'name_en' => 'General Terms (GTC)',  'name_de' => 'AGB',                  'href_en' => home_url( '/terms/' ),         'href_de' => home_url( '/de/agb/' ) ),
				    // Opens the Silktide preferences modal (added with the
				    // Cookiebot → Silktide swap, see inc/consent.php). href_* is
				    // '#' so a noscript user still gets a clickable target; the
				    // JS onclick cancels navigation and shows the modal instead.
				    //
				    // Silktide v2.0.1 public API: window.silktideConsentManager
				    //   exposes init / update / getInstance / resetConsent only.
				    //   showPreferences() was assumed in the original writeup
				    //   but is not part of the published surface, so the click
				    //   silently no-op'd. The supported way to reopen the
				    //   preferences modal is getInstance().toggleModal(true).
				    array(
					    'name_en' => 'Cookie settings',
					    'name_de' => 'Cookie-Einstellungen',
					    'href_en' => '#',
					    'href_de' => '#',
					    'onclick' => "if (window.silktideConsentManager && typeof window.silktideConsentManager.getInstance === 'function') { var inst = window.silktideConsentManager.getInstance(); if (inst && typeof inst.toggleModal === 'function') { inst.toggleModal(true); } } return false;",
				    ),
			    ),
		);
	}
endif;

if ( ! function_exists( 'emifree_social_links' ) ) :
	function emifree_social_links() {
		return array(
			array(
				'name' => 'LinkedIn',
				'href' => 'https://www.linkedin.com/company/emifree',
				'svg'  => 'M20.45 20.45h-3.55v-5.57c0-1.33-.02-3.04-1.85-3.04-1.85 0-2.14 1.45-2.14 2.94v5.67H9.36V9h3.41v1.56h.05c.48-.9 1.64-1.85 3.38-1.85 3.61 0 4.28 2.38 4.28 5.47v6.27zM5.34 7.43a2.06 2.06 0 110-4.12 2.06 2.06 0 010 4.12zM7.12 20.45H3.56V9h3.56v11.45z',
			),
			// YouTube, stroke-based outline: rounded-rect screen frame
			// + play-triangle. Single <path d="..."> with two subpaths,
			// matching the LinkedIn / Email convention (fill="none",
			// stroke="currentColor", stroke-width=2, viewBox 0 0 24 24
			// in footer.php).
			array(
				'name' => 'YouTube',
				'href' => 'https://www.youtube.com/@Emifree-Berlin',
				'svg'  => 'M2 8 a4 4 0 0 1 4 -4 h12 a4 4 0 0 1 4 4 v8 a4 4 0 0 1 -4 4 h-12 a4 4 0 0 1 -4 -4 z M10 9 l5 3 l-5 3 z',
			),
			array(
				'name' => 'Email',
				'href' => 'mailto:info@emifree.com',
				'svg'  => 'M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
			),
		);
	}
endif;