<?php
/**
 * Emifree Theme, primary entry point.
 *
 * Responsibilities:
 *  - Enqueue built CSS (and per-section JS via wp_enqueue_script when added)
 *  - Declare theme support (title-tag, post-thumbnails)
 *  - Provide template helpers (loaded on demand in subsequent pieces)
 *  - Wire the Contact form AJAX handler (Piece 9)
 *  - Wire analytics tag emission via inc/analytics.php (GA4 + GSC + Bing)
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'EMIFREE_THEME_VERSION' ) ) {
	define( 'EMIFREE_THEME_VERSION', '1.7.0' );
}

// Virtual-route version for the per-product long-form landing pages
// (/en/products/{slug}/, /de/produkte/{slug}/, ...).
// Bumped whenever emifree_get_product_virtual_routes() gains or changes
// an entry; the diff triggers one flush_rewrite_rules() in
// inc/products-page-routes.php so the new patterns land in
// `rewrite_rules` without manual intervention. Mechanical EN+DE was
// entry '1'; adding the Electrostatic EN+DE pair on 2026-10-14
// bumped it to '2'; adding the Dust EN+DE pair on 2026-10-14 bumped
// it to '3'.
if ( ! defined( 'EMIFREE_PRODUCT_ROUTES_VERSION' ) ) {
	define( 'EMIFREE_PRODUCT_ROUTES_VERSION', '3' );
}

// Virtual-route version for the Knowledge hub sub-section landings
// (/en/knowledge/{slug}/, /de/wissen/{slug}/, ...). Bumped whenever
// emifree_register_knowledge_route() gains a new explicit rule or
// the dispatcher whitelist ($emifree_subsection_templates) gains a
// new entry. The diff triggers one flush_rewrite_rules() inside
// emifree_register_knowledge_route() so the new patterns land in
// `rewrite_rules` without manual intervention.
//
// Version history:
//   '1' — initial 8 rules (insights / about / downloads / tools in
//         EN + DE, plus 'ueber-uns' DE-side alias for 'about').
//   '2' — adding HEPA Filters EN+DE pair on 2026-10-14 (the chip
//         on the principal hero now routes to
//         /en/knowledge/hepa-filters-cnc-industrial-workshops/ and
//         /de/wissen/hepa-filter-cnc-industrielle-werkstaetten/).
//   '3' — adding HEPA slugs to the broad ^en/knowledge/([^/]+) and
//         ^de/wissen/([^/]+) rules' negative lookaheads so the broad
//         "post" dispatcher doesn't preempt the explicit HEPA
//         "subsection" rule. Without this, the broad rule's
//         negative lookahead (which is keyed on insights|about|
//         downloads|tools) does not match HEPA and the broad rule
//         shadows the explicit one, dispatching HEPA as
//         emifree_knowledge=post and falling through to the
//         homepage since the post-dispatcher's tool whitelist
//         doesn't list HEPA.
if ( ! defined( 'EMIFREE_KNOWLEDGE_ROUTES_VERSION' ) ) {
	define( 'EMIFREE_KNOWLEDGE_ROUTES_VERSION', '3' );
}

// i18n.php shim, kept so the English section templates continue to
// work unchanged. The bilingual dispatcher (emifree_get_lang +
// function-guard approach) was retired; the German templates inline
// their own data. See inc/i18n.php for the full rationale.
require_once get_template_directory() . '/inc/i18n.php';

// SEO helpers, defines emifree_seo_page(), emifree_seo_page_with_schema(),
// emifree_seo_blog_post(), and the EMIFREE_SITE_URL constant. Used by
// page-blog.php, page-blog-post.php, and the German blog shim siblings.
// Loaded globally so every page template can call into it; defining
// functions inside inc/seo.php is idempotent (no re-declare errors).
require_once get_template_directory() . '/inc/seo.php';

// Analytics helpers, emits Google Analytics 4 + GSC + Bing Webmaster
// verification tags against wp_head. Each tag is gated on a wp-config
// constant (EMIFREE_GA4_ID, EMIFREE_GSC_VERIFICATION,
// EMIFREE_BING_VERIFICATION) so the same theme ships to staging +
// production with different IDs. Loaded globally so the head tags
// appear on every page that hits the theme, including the static
// front-page and the legal pages.
require_once get_template_directory() . '/inc/analytics.php';

// Consent management, emits Silktide Consent Manager on wp_head (priority 1)
// which in turn drives Google Consent Mode v2 calls into the gtag loader
// loaded by inc/analytics.php at priority 3. Replaces the previously
//-referenced Cookiebot plugin (installed at wp-content/plugins/cookiebot/
// but unconfigured, no CBID set in the `cookiebot-cbid` WP option).
// The init config is language-aware: EN or DE based on emifree_get_lang().
// The functional category loads the Tawk.to widget script only when the
// user accepts it, so the chat no longer fires cookies / network
// requests before consent (it used to load unconditionally).
require_once get_template_directory() . '/inc/consent.php';

// Blog CPT, blog_post custom post type + meta + sidebar meta box +
// slug-mirroring helper. Registered as invisible to the front end
// (rewrite=false, publicly_queryable=false) so the existing
// ^blog/([^/]+)/?$ rewrite in emifree_register_blog_route() stays the
// canonical source of routing. CPT entries are resolved per-request
// inside the page-blog-post*.php shims.
require_once get_template_directory() . '/inc/cpt-blog.php';

// SEO route surfaces, virtual /robots.txt + /sitemap.xml emitted by
// the theme. Single source of truth (no physical files at the
// document root), subpath-safe via home_url(). Each file owns its
// rewrite rule + query var + template_redirect handler.
require_once get_template_directory() . '/inc/robots.php';
require_once get_template_directory() . '/inc/sitemap.php';

// LLM manifest, /llms.txt + /de/llms.txt so AI crawlers (GPTBot,
// ClaudeBot, Perplexity, Google-Extended, etc.) get a single,
// structured, plain-text manifest of who we are, our product line,
// and the principal URLs the site serves. Same virtual-route
// pattern as robots.txt + sitemap.xml; loaded globally so the
// rewrite rules register before any request can land.
require_once get_template_directory() . '/inc/llms.php';

// IndexNow, fires wp_remote_post to api.indexnow.org on every
// blog_post save. Gated on EMIFREE_INDEXNOW_KEY + EMIFREE_INDEXNOW_HOST
// being non-empty (defaults to empty in wp-config); no-op locally.
require_once get_template_directory() . '/inc/indexnow.php';

// Built-in SMTP settings page (no plugin required). Registers
// Settings → Emifree SMTP and wires the saved credentials into
// PHPMailer via the phpmailer_init action so wp_mail() delivers
// through a real SMTP server on hosts without a local MTA.
require_once get_template_directory() . '/inc/smtp-settings.php';

// Long Cache-Control headers for static assets, videos, images,
// built CSS/JS. PageSpeed flagged an 8.8 MiB cache-dwell savings
// because LocalWP's nginx serves static files with max-age=300 (or
// no Cache-Control at all for video MIME types). Replacing the
// upstream headers from PHP via wp_headers works on every host
// (Apache, nginx, LiteSpeed, Cloudflare) and clears the audit.
require_once get_template_directory() . '/inc/cache-headers.php';

// Security response headers + 404 leak reduction. The default WP 404
// page leaks a meaningful amount of information that helps anyone
// probing for vulnerabilities:
//   - <meta name="generator" content="WordPress X.Y.Z" />, exact WP
//     version, which lets attackers target known version-specific CVEs.
//   - <style id="wp-img-auto-sizes-contain-inline-css"> and similar
//     <style id="wp-...-inline-css"> blocks, each one is a unique
//     signature identifying which plugin or core subsystem is active.
//     "wp-img-auto-sizes-contain" is the per-page inline-CSS
//     fingerprint for the "Image Size Auto Include" plugin;
//     "wp-block-library" is the block editor's CSS. Listing them in
//     page source is the equivalent of yelling the plugin list out
//     into the empty lot for anyone who's listening.
//   - <link rel="sitemap" href="...">, the sitemap location is useful
//     for SEO but also tells attackers exactly where to find the
//     listing of posts, pages, custom post types, etc.
// inc/security-headers.php strips the generator tag, removes the WP
// global inline-style enqueue on 404 pages, and sets three baseline
// security headers (X-Content-Type-Options, Referrer-Policy, X-Frame-
// Options). See comments in inc/security-headers.php for the full
// rationale and what was deliberately NOT changed.
require_once get_template_directory() . '/inc/security-headers.php';

// Asset-version privacy + XML-RPC disable. Strips the `?ver=<theme or
// plugin version>` query string WP appends to enqueued assets (which
// leaks active WP + plugin versions into DevTools), and disables the
// XML-RPC endpoint (which is a brute-force + DDoS vector the site
// doesn't otherwise use). Companion to inc/security-headers.php; split
// out so each file has one reasoning block. See comments in
// inc/asset-version-priv.php for the full rationale and what was
// deliberately NOT changed.
require_once get_template_directory() . '/inc/asset-version-priv.php';

// Disable WindPress runtime play observer. The theme ships its own
// Tailwind build (assets/css/main.css), so WindPress's front-end
// runtime Tailwind v4 compiler is redundant and races the static
// stylesheet with v4-vs-v3 class definitions (visible "revert" ~1s
// after first paint). The observer checks a window flag at module
// load and bails out if set, so we just flip that flag in wp_head
// before the deferred module script evaluates. The plugin itself
// stays active for its admin/Wizard. See inc/windpress-disable.php
// for the full rationale.
require_once get_template_directory() . '/inc/windpress-disable.php';

// Auto-seed the WordPress page records that the long-form page
// templates (page-products-mechanical*.php, the Knowledge sub-pages,
// etc.) depend on. WordPress's template hierarchy auto-resolves
// `page-{slug}.php` based on a post's `post_name`; without a
// wp_posts row, the URL 404s even when the template file is on
// disk. The seeder runs on `init` (gated by a wp_option flag) and
// `after_switch_theme`, idempotently. See inc/page-seed.php.
require_once get_template_directory() . '/inc/page-seed.php';

// Virtual routes for the per-product long-form landing pages. The
// home-page product cards link to prefixed URLs (/en/products/mechanical/,
// /de/produkte/mechanische-filtration/) that don't match the bare
// /products/mechanical/ URL the WP page record resolves to. The
// routes here make the prefixed URLs the canonical entry, mirroring
// the /en/knowledge/... pattern used for the Knowledge sub-pages.
// See inc/products-page-routes.php.
require_once get_template_directory() . '/inc/products-page-routes.php';

// Translation twins: one page per language, linked to each other through
// the emifree_language / emifree_translation_of post meta, with an
// admin box that copies one page's Elementor layout onto its sibling.
// Replaces WPML/Polylang — see inc/translations.php for why the site
// deliberately runs without a multilingual plugin.
require_once get_template_directory() . '/inc/translations.php';

// Elementor documents behind the product routes. The six product
// pages are WordPress pages whose Elementor content lives in their
// own `_elementor_data`; this module resolves the document for a
// route, makes sure its stylesheet is enqueued (Elementor skips that
// on a non-singular request) and renders it — with the PHP template
// as the fallback for a page that has not been migrated yet.
// See inc/elementor-product-docs.php.
require_once get_template_directory() . '/inc/elementor-product-docs.php';

	// The Elementor landing documents behind /en/ and /de/. The landing
	// page is served from a WordPress page that carries an Elementor
	// document (one per language, linked as translation twins); this
	// module resolves the document for a route, makes sure its
	// stylesheet is enqueued (Elementor skips that on a non-singular
	// request) and renders it — with the PHP landing page as the
	// fallback for a language that has no document yet.
	// See inc/elementor-landing-docs.php.
	require_once get_template_directory() . '/inc/elementor-landing-docs.php';

// Server side of the Elementor Pro (atomic) contact form: the Tier-1
// antispam checks re-implemented on the Pro path, the subject-line
// resolution Elementor Pro does not do, and the runtime nonce refresh
// that keeps cached pages submittable. The classic form in
// template-parts/partials/contact-form.php is untouched and keeps
// working; see inc/atomic-form.php for the full rationale.
require_once get_template_directory() . '/inc/atomic-form.php';

// AI content disclosure (EU AI Act Art. 50): the registry of AI-generated
// assets, the badge, and the machine-readable marker. The classic prints
// the badge from its own template parts; here the media is an Elementor
// widget, so the badge is injected into the rendered document. See
// inc/ai-disclosure.php for the full rationale.
require_once get_template_directory() . '/inc/ai-disclosure.php';

/**
 * Home subpath, the directory under which WordPress is installed
 * on this site, derived from home_url(). '' for a root install
 * (home_url returns 'https://example.com', no path component),
 * '/wordpress' for a subpath install (home_url returns
 * 'https://example.com/wordpress', path is '/wordpress').
 *
 * The site lives at one of these locations, and every internal path
 * we generate or compare against (e.g. '/de/', '/impressum/') is
 * RELATIVE to this subpath, not to the bare domain. The /de/
 * rewrite rule WP registers, for example, resolves against the
 * home subpath, so '/de/' on a root install becomes
 * 'https://example.com/de/' and on a subpath install becomes
 * 'https://example.com/wordpress/de/'.
 *
 * Used by emifree_get_lang(), emifree_maybe_redirect_home_to_de(),
 * the navigation / footer helpers, and the JS path-swap helper
 * (via wp_localize_script). Cached statically after first call so
 * the parse_url hit happens once per request.
 */
function emifree_home_subpath() {
	static $emifree_cached = null;
	if ( null !== $emifree_cached ) {
		return $emifree_cached;
	}
	$emifree_home_path = parse_url( home_url(), PHP_URL_PATH );
	$emifree_cached    = rtrim( (string) $emifree_home_path, '/' );
	return $emifree_cached;
}

/**
 * Get the active site language code ('en' or 'de') for the Header
 * dispatcher. Path is the source of truth, a request to /de/...
 * always resolves to 'de', even on a first visit with no cookie
 * (e.g. after the / → /de/ 301 redirect lands a fresh user on /de/).
 * The emifree_lang cookie is the fallback for routes that don't
 * carry the language prefix (/impressum/, /blog/, etc.); default
 * is 'en'. Mirrors the path-then-cookie pattern in inc/nav.php and
 * inc/footer.php.
 *
 * Subpath-aware: the /de prefix check is run against the URI with
 * the home subpath stripped, so '/wordpress/de/impressum/' on a
 * subpath install matches as well as '/de/impressum/' on a root
 * install.
 */
/**
 * The language of the page being rendered, from the ROUTE or the page's
 * own meta — never from the cookie.
 *
 * The PATH is the source of truth where it says something: a German route is
 * /de/… . The prefix is matched on the segment boundary, so '/de' before
 * '/en' cannot be ambiguous and a bare '/deutsch' is not German.
 *
 * But this line's German PAGES carry German slugs WITHOUT the /de prefix
 * (/produkte/entstaubung/), and the Elementor editor previews a landing
 * document on the document's OWN permalink (/emifree-landing-de/) — neither
 * of which the path can read. The page's own `emifree_language` meta can,
 * and it is the authority for its own page.
 *
 * Returns '' when neither says anything — the caller decides then.
 *
 * @return string 'en', 'de' or ''.
 */
function emifree_route_language() {
	$emifree_uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$emifree_uri  = (string) parse_url( $emifree_uri, PHP_URL_PATH );
	$emifree_home = emifree_home_subpath();
	if ( '' !== $emifree_home && 0 === strpos( $emifree_uri, $emifree_home ) ) {
		$emifree_uri = substr( $emifree_uri, strlen( $emifree_home ) );
	}
	if ( '/de' === $emifree_uri || 0 === strpos( $emifree_uri, '/de/' ) ) {
		return 'de';
	}
	if ( '/es' === $emifree_uri || 0 === strpos( $emifree_uri, '/es/' ) ) {
		return 'es';
	}
	if ( '/en' === $emifree_uri || 0 === strpos( $emifree_uri, '/en/' ) ) {
		return 'en';
	}
	if ( function_exists( 'emifree_get_post_language' ) ) {
		$emifree_post_id = get_queried_object_id();
		if ( $emifree_post_id ) {
			$emifree_page_lang = emifree_get_post_language( $emifree_post_id );
			if ( 'de' === $emifree_page_lang || 'en' === $emifree_page_lang || 'es' === $emifree_page_lang ) {
				return $emifree_page_lang;
			}
		}
	}
	return '';
}

/**
 * Get the active site language code ('en' or 'de') for the Header
 * dispatcher. Path is the source of truth for a request to /de/...
 * always resolves to 'de', even on a first visit with no cookie
 * (e.g. after the / → /de/ 301 redirect lands a fresh user on /de/).
 * The emifree_lang cookie is the fallback for routes that don't
 * carry the language prefix (/impressum/, /blog/, etc.); default
 * is 'en'. Mirrors the path-then-cookie pattern in inc/nav.php
 * and inc/footer.php.
 *
 * Subpath-aware: the /de prefix check is run against the URI with
 * the home subpath stripped, so '/wordpress/de/impressum/' on a
 * subpath install matches as well as '/de/impressum/' on a root
 * install.
 */
function emifree_get_lang() {
	$emifree_lang = emifree_route_language();
	if ( '' !== $emifree_lang ) {
		return $emifree_lang;
	}
	if ( ! isset( $_COOKIE['emifree_lang'] ) ) {
		return 'en';
	}
	$emifree_raw = strtolower( sanitize_text_field( wp_unslash( $_COOKIE['emifree_lang'] ) ) );
	return in_array( $emifree_raw, array( 'en', 'de', 'es' ), true ) ? $emifree_raw : 'en';
}

/**
 * Enqueue built stylesheet (assets/css/main.css, committed to the repo so
 * the theme is install-and-go). Also enqueues per-section JS files.
 * Per-section JS is loaded only on pages where the section actually
 * renders, header.js loads everywhere (header.php is global), the
 * others load only on the routes that use them.
 */
function emifree_enqueue_assets() {
	// The main stylesheet is loaded non-blocking via the standard
	// preload + media-swap pattern. The <link rel="preload"> hints the
	// browser to start the fetch in parallel with HTML parsing; the
	// onload handler promotes the asset to a real stylesheet once the
	// bytes arrive. Without this, PageSpeed Insights flags main.css as
	// a render-blocking resource (~300ms on mobile) even though the
	// file is only 35 KB, the bottleneck is the network RTT, not the
	// parse time.
	//
	// The <noscript> fallback keeps the stylesheet in the document for
	// visitors with JS disabled, without it the page would render
	// unstyled. The onload media-swap is the widely-supported
	// "print-trick" pattern: setting media="print" defers the
	// stylesheet's application (browsers don't apply print-media rules
	// to the screen), then flipping media to "all" once the file is
	// loaded. No JS framework needed, no FOUC for the rest of the
	// sections (the cached layout settles in <50ms once the swap fires).
	$emifree_css_url  = get_template_directory_uri() . '/assets/css/main.css';
	// Use the privacy-preserving asset-version constant from
	// inc/asset-version-priv.php (loaded earlier in functions.php).
	// EMIFREE_THEME_VERSION would leak the active theme build into the
	// rendered HTML on every page; EMIFREE_PUBLIC_ASSET_VER rewrites to
	// a constant '1' that doesn't carry version information.
	$emifree_css_ver  = defined( 'EMIFREE_PUBLIC_ASSET_VER' ) ? EMIFREE_PUBLIC_ASSET_VER : '1';
	add_action(
		'wp_head',
		static function () use ( $emifree_css_url, $emifree_css_ver ) {
			// Render-blocking stylesheet. The previous implementation
			// used the print-trick (`<link rel="preload" as="style" onload="this.rel='stylesheet'">`)
			// to defer application of main.css until after first paint,
			// which moved ~300ms of render-blocking onto the FCP path
			// but introduced a 0.42 CLS contribution — first paint
			// rendered unstyled HTML, then the onload swap applied the
			// stylesheet, and every Tailwind-styled element reflowed
			// (nav `hidden md:block` toggled display, spacing/sizing
			// utilities applied, etc.). For a 36 KB stylesheet, the
			// render-blocking cost is small (~50-80ms on mobile after
			// HTTP caching) and the CLS win is large. PageSpeed and
			// Lighthouse both weight CLS at 0.1+ as a higher-impact
			// regression than FCP, so the trade favors blocking.
			//
			// The fetchpriority hint reduces TTFB for the small file
			// on HTTP/2-capable hosts (LocalWP nginx, production CDN).
			echo '<link rel="stylesheet" href="' . esc_url( $emifree_css_url ) . '?ver=' . esc_attr( $emifree_css_ver ) . '" fetchpriority="high">' . "\n";
		},
		3
	);

	// AI disclosure badge (EU AI Act Art. 50).
	//
	// A standalone file rather than a block in tailwind.src.css: this is
	// the compliance surface for Art. 50. Keeping it out of the Tailwind
	// build means (a) it survives a `npm run build` untouched, (b) it can
	// be reviewed as one self-contained artifact, and (c) it ships
	// without requiring a Node toolchain on the deploy machine.
	//
	// main.css is printed at wp_head priority 3 and this one is enqueued
	// (wp_head priority 8), so the badge rules win on equal specificity.
	wp_enqueue_style(
		'emifree-ai-disclosure',
		get_template_directory_uri() . '/assets/css/ai-disclosure.css',
		array(),
		defined( 'EMIFREE_PUBLIC_ASSET_VER' ) ? EMIFREE_PUBLIC_ASSET_VER : '1'
	);

	// Global header script, loaded on every page because the
	// header is rendered by header.php globally.
	wp_enqueue_script(
		'emifree-header',
		get_template_directory_uri() . '/assets/js/sections/header.js',
		array(),
		EMIFREE_THEME_VERSION,
		true
	);

	// Page-level script, hero video autoplay retry, sticky header,
	// mobile menu toggle, contact form AJAX, smooth-scroll. Loaded
	// globally because the hero + header render on every page.
	wp_enqueue_script(
		'emifree-page',
		get_template_directory_uri() . '/assets/js/main.js',
		array( 'emifree-header' ),
		EMIFREE_THEME_VERSION,
		true
	);

	// Subpath metadata, header.js needs to know where WordPress is
	// installed so language-swap math and nav-link click handlers
	// preserve the install subpath on subpath installs like
	// /wordpress/. Mirrors inc/nav.php + inc/footer.php + emifree_get_lang()
	// which all strip emifree_home_subpath() before doing prefix checks.
	wp_localize_script(
		'emifree-header',
		'emifreeSite',
		array(
			'homeSubpath' => emifree_home_subpath(), // '' on root, '/wordpress' on /wordpress install
		)
	);
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_assets' );

/**
 * Theme support declarations. title-tag delegates <title> rendering to WP;
 * post-thumbnails enables featured image support.
 */
add_theme_support( 'title-tag' );
add_theme_support( 'post-thumbnails' );

/**
 * Language-aware <html lang="…"> attribute.
 *
 * WP's default language_attributes() emits the WP locale (en-US on this
 * install) on every page, including /de/, /de/impressum/, /de/blog/,
 * and every other German route. That breaks SEO (Google treats the
 * German content as English) and accessibility (screen readers use
 * the lang attribute to pick a pronunciation voice).
 *
 * The active language is path-then-cookie (see emifree_get_lang()),
 * which means a fresh visitor on /de/ who never set a cookie still
 * gets <html lang="de">. The filter only swaps the lang= value;
 * dir="ltr" (and any future attributes WP adds) is preserved by
 * preg_replace against the existing output.
 */
function emifree_filter_language_attributes( $emifree_output ) {
	$emifree_lang_code = function_exists( 'emifree_get_lang' ) ? emifree_get_lang() : 'en';
	$emifree_full_locale = ( 'de' === $emifree_lang_code ) ? 'de' : 'en-US';
	// WP's language_attributes() returns a string that starts with
	// lang="..." (no leading space), match both that and the
	// " lang=..." form so a future WP version adding dir="ltr" or
	// any other leading attribute doesn't break the swap.
	return preg_replace( '/(^|\s)lang="[^"]*"/', '$1lang="' . esc_attr( $emifree_full_locale ) . '"', (string) $emifree_output );
}
add_filter( 'language_attributes', 'emifree_filter_language_attributes' );

/**
 * Skip WP's redirect_canonical for the virtual /robots.txt, /sitemap.xml,
 * and /llms.txt endpoints.
 *
 * redirect_canonical() runs at template_redirect priority -100, earlier
 * than any rewrite rule we register, and 301-redirects the bare URL to
 * the trailing-slash form when pretty-permalinks are enabled. That's
 * harmless for posts/pages, but for the virtual files above it produces
 * a wasted 301 round-trip on every Bing WMT / GSC / IndexNow / llms.txt
 * fetcher hit, and breaks any tool that doesn't follow redirects.
 *
 * The fix: filter redirect_canonical to return false for these paths.
 * Our rewrite rules (loosened to accept both forms in inc/robots.php,
 * inc/sitemap.php, inc/llms.php) handle the response directly, so the
 * canonical redirect would just add latency.
 */
function emifree_skip_redirect_canonical_for_virtual_files( $emifree_redirect ) {
	if ( ! is_string( $emifree_redirect ) ) {
		return $emifree_redirect;
	}
	$emifree_path = (string) parse_url( $emifree_redirect, PHP_URL_PATH );
	if ( in_array( $emifree_path, array( '/robots.txt/', '/sitemap.xml/', '/llms.txt/', '/de/llms.txt/' ), true ) ) {
		return false;
	}
	return $emifree_redirect;
}
add_filter( 'redirect_canonical', 'emifree_skip_redirect_canonical_for_virtual_files' );

/**
 * /.well-known/apple-app-site-association, static file route.
 *
 * Apple's universal-link spec requires the AASA file to be served
 * from `https://<domain>/.well-known/apple-app-site-association` (or
 * from `/apple-app-site-association` as a fallback). The file is a
 * real static JSON file on disk under app/public/.well-known/, but
 * WordPress's rewrite rules catch the path before nginx serves it
 * as a static file, so the AASA fetch would 404 without an explicit
 * rewrite. This dispatcher:
 *   1. Matches the URL at the rewrite level.
 *   2. Reads the file from disk.
 *   3. Streams it with application/json Content-Type and exits
 *      before WP renders its 404 template.
 *
 * The legacy redirect map (emifree_legacy_redirect_map) keeps the
 * /apple-app-site-association/ → /.well-known/apple-app-site-association
 * alias so any inbound link to the bare URL still lands on a 200.
 */
function emifree_register_apple_app_site_association_route() {
	add_rewrite_rule(
		'^\.well-known/apple-app-site-association/?$',
		'index.php?emifree_apple_aasa=1',
		'top'
	);
	add_rewrite_rule(
		'^apple-app-site-association/?$',
		'index.php?emifree_apple_aasa=1',
		'top'
	);
}
add_action( 'init', 'emifree_register_apple_app_site_association_route' );

function emifree_register_apple_aasa_query_var( $vars ) {
	$vars[] = 'emifree_apple_aasa';
	return $vars;
}
add_filter( 'query_vars', 'emifree_register_apple_aasa_query_var' );

function emifree_serve_apple_app_site_association() {
	if ( ! get_query_var( 'emifree_apple_aasa' ) ) {
		return;
	}
	$emifree_aasa_path = ABSPATH . '.well-known/apple-app-site-association';
	if ( ! file_exists( $emifree_aasa_path ) ) {
		status_header( 404 );
		nocache_headers();
		return;
	}
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, static JSON file on disk, no user input.
	echo file_get_contents( $emifree_aasa_path );
	exit;
}
add_action( 'template_redirect', 'emifree_serve_apple_app_site_association', 5 );

/**
 * Legal page routing, /impressum/, /privacy/, /terms/.
 *
 * The page-{slug}.php templates (and the SEO/body data in inc/legal.php
 * + inc/seo.php) are on disk; only the URI-to-template binding is
 * missing. Rather than creating empty Pages in wp_posts, we route
 * the slugs directly to the page-{slug}.php templates via a single
 * add_rewrite_rule. WP then treats the URI as if a matching Page
 * existed, with the page-{slug}.php falling out of the template
 * hierarchy naturally. The page shims do their own SEO registration
 * + body rendering via emifree_seo_register() / emifree_render_legal_page_body().
 *
 * Rewrite rules are stored in the wp_options table; we flush them on
 * theme activation (switch_theme) so the binding lands without manual
 * permalink re-saves. Note: this is the "rewrite-on-activation"
 * standard pattern.
 */
function emifree_register_legal_routes() {
	add_rewrite_rule(
		'^impressum/?$',
		'index.php?emifree_legal=impressum&emifree_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^privacy/?$',
		'index.php?emifree_legal=privacy&emifree_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^terms/?$',
		'index.php?emifree_legal=terms&emifree_lang=en',
		'top'
	);
	// German (de) routes, slug names match the German page names
	// (impressum unchanged, datenschutz, agb).
	add_rewrite_rule(
		'^de/impressum/?$',
		'index.php?emifree_legal=impressum&emifree_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/datenschutz/?$',
		'index.php?emifree_legal=datenschutz&emifree_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/agb/?$',
		'index.php?emifree_legal=agb&emifree_lang=de',
		'top'
	);
}
add_action( 'init', 'emifree_register_legal_routes' );

/**
 * Legacy-URL redirects for legal pages.
 *
 * The site used to expose the legal pages under per-language-with-suffix
 * slugs (e.g. /agb-en/, /impressum-de/, /de-agb/) before the
 * single-route-per-language scheme was settled on (/terms/, /impressum/,
 * /privacy/ for English; /de/agb/, /de/impressum/, /de/datenschutz/ for
 * German).  Old inlinks, from cached crawls, social shares, third-party
 * directories, and the React app's old index.html, still hit those
 * paths today and WP returns 404.  Each request ends up as a dead end in
 * the eyes of both users and search engines.
 *
 * The map below 301-redirects every known legacy variant to its canonical
 * equivalent.  301 is the right status for an old URL that has permanently
 * moved (vs. 302 for a temporarily different location): search engines
 * fold link equity into the new URL and stop re-crawling the legacy one.
 *
 * Subpath-aware: the home subpath (`/wordpress` on a subpath install) is
 * reattached to the destination because `wp_safe_redirect()` strips it
 * from `home_url()` calls inside the destination.  On a root install the
 * subpath is '' so this is a no-op.
 *
 * Hooked on `request` (priority 1) so the redirect fires before WP runs
 * any database queries for the requested post.  This keeps the no-op case
 * (the URL is already canonical) free, and the legitimate-redirect case
 * fast (no DB round-trip).
 *
 * Last edit: 2026-08-05, added 22 legacy variants after a probe showed
 * every `*-en/` / `*-de/` / `de-*-` URL still returning 404 against the
 * production server.
 */
function emifree_redirect_legacy_legal_urls( $query_vars ) {
	$emifree_uri = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$emifree_uri = (string) parse_url( $emifree_uri, PHP_URL_PATH );
	if ( '' === $emifree_uri ) {
		return $query_vars;
	}

	// Reattach the home subpath.  emifree_home_subpath() returns '/wordpress'
	// (or '' on a root install); the destination URLs the redirect map
	// emits are site-absolute, so they need the subpath as a prefix.
	$emifree_subpath = emifree_home_subpath();

	// Map legacy request-URI (subpath-stripped, lower-cased, leading/trailing
	// slashes trimmed) → destination path the browser should land on.
	// The destination paths are also subpath-stripped so we can prefix
	// $emifree_subpath uniformly.
	$emifree_uri_stripped = $emifree_uri;
	if ( '' !== $emifree_subpath && 0 === strpos( $emifree_uri_stripped, $emifree_subpath ) ) {
		$emifree_uri_stripped = substr( $emifree_uri_stripped, strlen( $emifree_subpath ) );
	}
	$emifree_key = trim( strtolower( $emifree_uri_stripped ), '/' );

	$emifree_redirects = array(
		// Old per-language-with-suffix slugs (English pages tagged `-en`).
		'agb-en'         => '/terms/',
		'impressum-en'   => '/impressum/',
		'privacy-en'     => '/privacy/',
		'terms-en'       => '/terms/',
		// Old per-language-with-suffix slugs (German pages tagged `-de`,
		// not to be confused with the canonical /de/agb/ family).
		'agb-de'         => '/de/agb/',
		'impressum-de'   => '/de/impressum/',
		'privacy-de'     => '/de/datenschutz/',
		'terms-de'       => '/de/agb/',
		// Hyphen-prefixed de language slug variants (pre-rewrite).
		'de-agb'         => '/de/agb/',
		'de-impressum'   => '/de/impressum/',
		'de-datenschutz' => '/de/datenschutz/',
		'de-privacy'     => '/de/datenschutz/',
		'de-terms'       => '/de/agb/',
		// Slash-form German variants, the English slugs (/privacy/,
		// /terms/) under the /de/ prefix. These are "wrong" URLs a
		// visitor or inbound link might type, and previously 404'd
		// because the rewrite rules only accept the German slugs
		// (datenschutz, agb). Each one lands on the canonical German
		// legal page.
		'de/privacy'     => '/de/datenschutz/',
		'de/terms'       => '/de/agb/',
		// Bare-suffix-less variants that show up in third-party directories.
		'agb'            => '/terms/',
		'gtc'            => '/terms/',
		// Old "/en/" subpath variants (the canonical URL is /terms/, not
		// /en/terms/, but historically some legal-link scripts prefixed
		// /en/ before the route was settled on).
		'en/agb'         => '/terms/',
		'en/impressum'   => '/impressum/',
		'en/privacy'     => '/privacy/',
		'en/terms'       => '/terms/',
		// German slug under the English /en/ prefix, also "wrong",
		// a visitor typing /en/datenschutz/ gets the English privacy
		// page (the only legal content in EN with the same semantic
		// meaning).
		'en/datenschutz' => '/privacy/',
		// Old "terms-of-service" / "tos" / "imprint" English variants.
		'tos'            => '/terms/',
		'terms-of-service' => '/terms/',
		'imprint'        => '/impressum/',
	);

	if ( ! isset( $emifree_redirects[ $emifree_key ] ) ) {
		return $query_vars;
	}

	$emifree_dest = $emifree_subpath . $emifree_redirects[ $emifree_key ];
	$emifree_dest = home_url( $emifree_dest );

	wp_safe_redirect( $emifree_dest, 301 );
	exit;
}
add_filter( 'request', 'emifree_redirect_legacy_legal_urls', 1 );

/**
 * Expose the emifree_legal and emifree_lang query vars so WP
 * recognizes them. The template_redirect hook then routes the
 * request to the right page-{slug}.php template based on the
 * query var.
 */
function emifree_register_legal_query_var( $vars ) {
	$vars[] = 'emifree_legal';
	$vars[] = 'emifree_lang';
	return $vars;
}
add_filter( 'query_vars', 'emifree_register_legal_query_var' );

/**
 * On the template_redirect step, if the request carries our
 * emifree_legal query var, hand the template selection to the
 * matching page-{slug}.php template. The slug includes the
 * language prefix (e.g. "impressum" for English, "impressum"
 * for German, same slug because we use one template per page
 * that dispatches on emifree_lang).
 */
function emifree_route_legal_template() {
	$emifree_slug = get_query_var( 'emifree_legal' );
	$emifree_lang = get_query_var( 'emifree_lang' );
	if ( ! $emifree_slug ) {
		return;
	}
	$emifree_templates = array(
		// English
		'impressum'   => 'page-impressum.php',
		'privacy'     => 'page-privacy.php',
		'terms'       => 'page-terms.php',
		// German
		'datenschutz' => 'page-de-datenschutz.php',
		'agb'         => 'page-de-agb.php',
	);
	// German Impressum uses the same slug as English (just /de/impressum/).
	if ( 'de' === $emifree_lang && 'impressum' === $emifree_slug ) {
		$emifree_template = 'page-de-impressum.php';
	} elseif ( isset( $emifree_templates[ $emifree_slug ] ) ) {
		$emifree_template = $emifree_templates[ $emifree_slug ];
	} else {
		return;
	}
	if ( ! isset( $emifree_template ) ) {
		return;
	}
	add_filter(
		'template_include',
		static function ( $template ) use ( $emifree_template ) {
			$emifree_target = locate_template( $emifree_template );
			return $emifree_target ? $emifree_target : $template;
		}
	);
}
add_action( 'template_redirect', 'emifree_route_legal_template' );

/**
 * Flush rewrite rules on theme activation so the legal + blog routes
 * take effect immediately after install/switch. Without this, the
 * user would need to re-save permalinks under Settings > Permalinks
 * to see /impressum/ /privacy/ /terms/ /blog/ resolve.
 */
function emifree_flush_section_rewrite_rules() {
	emifree_register_legal_routes();
	emifree_register_blog_route();
	emifree_register_knowledge_route();
	emifree_register_blog_cpt();
	if ( function_exists( 'emifree_register_robots_route' ) ) {
		emifree_register_robots_route();
	}
	if ( function_exists( 'emifree_register_sitemap_route' ) ) {
		emifree_register_sitemap_route();
	}
	if ( function_exists( 'emifree_register_llms_route' ) ) {
		emifree_register_llms_route();
	}
	flush_rewrite_rules( false );
}
add_action( 'after_switch_theme', 'emifree_flush_section_rewrite_rules' );

/**
 * One-shot self-flush on the next page load after the routing code
 * was added. The transient flag (`emifree_section_routes_flushed`)
 * is set after a successful flush, so this only runs once per deploy
 * (not on every request). After it fires, `after_switch_theme`
 * continues to handle future theme switches.
 *
 * Also clears the legacy `emifree_legal_routes_flushed` transient
 * from earlier versions (Piece 12-14) so installs that already
 * flushed under the old name won't have a stale flag blocking the
 * unified flush from firing.
 */
function emifree_maybe_flush_section_routes() {
	if ( get_transient( 'emifree_section_routes_flushed_v16' ) ) {
		return;
	}
	emifree_register_legal_routes();
	emifree_register_blog_route();
	emifree_register_knowledge_route();
	emifree_register_homepage_lang_route();
	emifree_register_blog_cpt();
	if ( function_exists( 'emifree_register_robots_route' ) ) {
		emifree_register_robots_route();
	}
	if ( function_exists( 'emifree_register_sitemap_route' ) ) {
		emifree_register_sitemap_route();
	}
	if ( function_exists( 'emifree_register_llms_route' ) ) {
		emifree_register_llms_route();
	}
	if ( function_exists( 'emifree_register_apple_app_site_association_route' ) ) {
		emifree_register_apple_app_site_association_route();
	}
	// Hard flush (true), the soft flush (false) only updates when rules
	// changed, which can leave stale v4 rules in the DB if the v4 transient
	// was set under a different code path. Hard flush is idempotent and
	// safe to call on every version bump.
	flush_rewrite_rules( true );
	delete_transient( 'emifree_legal_routes_flushed' );
	delete_transient( 'emifree_section_routes_flushed' );
	delete_transient( 'emifree_section_routes_flushed_v2' );
	delete_transient( 'emifree_section_routes_flushed_v3' );
	delete_transient( 'emifree_section_routes_flushed_v4' );
	delete_transient( 'emifree_section_routes_flushed_v5' );
	delete_transient( 'emifree_section_routes_flushed_v6' );
	delete_transient( 'emifree_section_routes_flushed_v7' );
	delete_transient( 'emifree_section_routes_flushed_v8' );
	delete_transient( 'emifree_section_routes_flushed_v9' );
	delete_transient( 'emifree_section_routes_flushed_v10' );
	delete_transient( 'emifree_section_routes_flushed_v11' );
	delete_transient( 'emifree_section_routes_flushed_v12' );
	delete_transient( 'emifree_section_routes_flushed_v13' );
	delete_transient( 'emifree_section_routes_flushed_v14' );
	delete_transient( 'emifree_section_routes_flushed_v15' );
	set_transient( 'emifree_section_routes_flushed_v16', 1, DAY_IN_SECONDS );
}
add_action( 'init', 'emifree_maybe_flush_section_routes', 99 );

/* -------------------------------------------------------------------------
 * /blog/ route, same plumbing pattern as the legal routes.
 *
 * Routes /blog/ to page-blog.php without requiring a Page record in
 * wp_posts. Page-blog.php handles its own SEO + body rendering.
 *
 * The German equivalents (/de/blog/, /de/blog/{slug}/) registered
 * alongside set emifree_blog_lang=de so the dispatcher can pick the
 * German sibling (page-blog-de.php, page-blog-post-de.php).
 * ------------------------------------------------------------------------- */

function emifree_register_blog_route() {
	add_rewrite_rule(
		'^blog/?$',
		'index.php?emifree_blog=index',
		'top'
	);
	add_rewrite_rule(
		'^blog/([^/]+)/?$',
		'index.php?emifree_blog=post&emifree_blog_slug=$matches[1]',
		'top'
	);
	// /en/blog/, explicit-English alias for /blog/ so the
	// /en/ → /en/blog/ nav link and any inbound /en/ prefixed
	// URLs resolve. The dispatcher picks the English template
	// (emifree_blog_lang defaults to '' which is treated as EN
	// by emifree_route_blog_template).
	add_rewrite_rule(
		'^en/blog/?$',
		'index.php?emifree_blog=index&emifree_blog_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^en/blog/([^/]+)/?$',
		'index.php?emifree_blog=post&emifree_blog_slug=$matches[1]&emifree_blog_lang=en',
		'top'
	);
	// German (de) blog routes, slug names mirror the English ones
	// so the link (href) just adds the /de/ prefix.
	add_rewrite_rule(
		'^de/blog/?$',
		'index.php?emifree_blog=index&emifree_blog_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/blog/([^/]+)/?$',
		'index.php?emifree_blog=post&emifree_blog_slug=$matches[1]&emifree_blog_lang=de',
		'top'
	);
}
add_action( 'init', 'emifree_register_blog_route' );

/**
 * Homepage language routes, /de/ and /en/.
 *
 * Each route registers as a SEPARATE WP rewrite so the homepage serves
 * the correct language even if the user's cookie is unset. We deliberately
 * don't tie these routes to a cookie: the language switcher sets the
 * cookie AND navigates, but a user who lands on /de/ directly (e.g. via
 * a Google search) sees German regardless of any saved preference, and
 * an English user hitting /en/ sees English even if their cookie expired.
 *
 * The bare / (and the alternate WP URL /index.php) is redirected to /de/
 * by emifree_maybe_redirect_home_to_de() below, that's the default-lang
 * flip, not this dispatcher.
 */
function emifree_register_homepage_lang_route() {
	add_rewrite_rule(
		'^de/?$',
		'index.php?emifree_homepage_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^en/?$',
		'index.php?emifree_homepage_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^es/?$',
		'index.php?emifree_homepage_lang=es',
		'top'
	);
}
add_action( 'init', 'emifree_register_homepage_lang_route' );

function emifree_register_homepage_lang_query_var( $vars ) {
	$vars[] = 'emifree_homepage_lang';
	return $vars;
}
add_filter( 'query_vars', 'emifree_register_homepage_lang_query_var' );

/**
 * Dispatch /de/ and /en/ to the matching homepage template.
 *
 * The bare / (and /index.php) is redirected to /de/ by
 * emifree_maybe_redirect_home_to_de() before this dispatcher runs,
 * so this callback only fires for the explicit /de/ and /en/
 * routes. Cookie-based language detection inside the templates
 * picks the right strings regardless, the dispatcher only picks
 * the template file.
 *
 * Three targets, in order of preference:
 *
 *   1. front-page-elementor.php — the Elementor document for that
 *      language (see inc/elementor-landing-docs.php). This is the
 *      migrated landing page: the editor changes the text and the
 *      images in Elementor, the route serves the document.
 *   2. front-page-de.php / front-page.php — the PHP landing page.
 *      The fallback for a language that has no Elementor document yet
 *      (a half-migrated site, a fresh install that has not been
 *      seeded). The PHP page stays in the repository on purpose: it is
 *      the reference the Elementor document is built from, and the
 *      safety net when the document is missing.
 */
function emifree_route_homepage_lang_template() {
	$emifree_lang = get_query_var( 'emifree_homepage_lang' );
	if ( 'de' === $emifree_lang ) {
		$emifree_target = locate_template( 'front-page-de.php' );
	} elseif ( 'en' === $emifree_lang ) {
		$emifree_target = locate_template( 'front-page.php' );
	} else {
		return;
	}

	// The Elementor document wins when the language has one.
	if ( function_exists( 'emifree_landing_document_id' ) && emifree_landing_document_id( $emifree_lang ) ) {
		$emifree_elementor = locate_template( 'front-page-elementor.php' );
		if ( $emifree_elementor ) {
			$emifree_target = $emifree_elementor;
		}
	}

	if ( ! $emifree_target ) {
		// Fall back to whatever the active front-page.php is so the
		// route serves content rather than 404'ing, better than a
		// blank white screen if a template file goes missing.
		$emifree_target = locate_template( 'front-page.php' );
	}
	add_filter(
		'template_include',
		static function ( $template ) use ( $emifree_target ) {
			return $emifree_target ? $emifree_target : $template;
		}
	);
}
add_action( 'template_redirect', 'emifree_route_homepage_lang_template' );

/**
 * Language-aware Header dispatcher.
 *
 * German pages must load header-de.php (the German twin of header.php)
 * instead of header.php.
 *
 * The swap lives at the top of header.php itself, not here: get_header()
 * resolves the header through locate_template(), and locate_template()
 * does NOT apply the template_include filter — that filter only ever
 * sees the MAIN template. A template_include filter therefore can never
 * swap the header; the earlier version of this function was a no-op
 * that would, if it had ever fired, have replaced the whole page with
 * the header markup.
 *
 * header.php now includes header-de.php when emifree_get_lang() is
 * 'de', which is URL-prefix aware — every German route gets the German
 * header, whichever template renders it.
 *
 * Note: header-de.php is provided by the user (data file mirror of
 * header.php with German strings).
 */

/**
 * Legacy URL redirect, old WPML permalinks and the old site's
 * flat slugs → the new site's /en/ or /de/ landing page (with
 * the matching in-page anchor where one exists).
 *
 * The old WordPress site used two URL patterns:
 *
 *   1. /language/<code>/<slug>/, the WPML permalink schema. The
 *      new theme doesn't register that pattern, so every /language/...
 *      URL the old site indexed now 404s. Examples: /language/de/
 *      startseite/, /language/pl/pobierz/, /language/cz/domovska-
 *      stranka/, /language/en/product/flexible-spiral-hose/.
 *
 *   2. Bare English/German slugs, /products/, /contact,
 *      /applications/, /careers/, /karriere/, /download_en/,
 *      /download/kat_emi_de.pdf, /mechanical-oil-mist-collector/,
 *      /electrostatic-oil-mist-collector/, /impressum/, etc.
 *
 * The new site unifies everything onto a single landing page per
 * language (/en/ and /de/), with the section previously rendered at
 * its own URL now appearing as a #section on the landing page. A
 * 301 from the old URL to the new one transfers PageRank and is
 * what Google Search Console needs to consolidate the index.
 *
 * Why PHP and not .htaccess? The redirect map lives in the theme
 * repo so it ships with every environment (local, staging,
 * production) and so a non-engineer can edit it without touching
 * server config. Priority 1 fires before the home-redirect at
 * priority 5 so /language/de/ hits the legacy map before the
 * homepage dispatcher tries to handle it.
 *
 * Why not just send everything to /en/? The old URLs were seen by
 * Google per-language, sending /language/de/startseite/ to /en/
 * would drop the visitor into the wrong language. We split on the
 * detected source language and send each visitor to the matching
 * landing page (DE old URL → /de/ landing page, EN old URL → /en/
 * landing page). The exception is /language/pl/... and /language/cz/
 * and /language/sk/, those languages are no longer shipped, so we
 * route them to /en/ (the closest fallback we'll ever offer).
 *
 * The map is a flat PHP array of exact-path => redirect-path. We
 * strip the home subpath before lookup so the same map works on a
 * root install and a /wordpress subpath install. We match on
 * the request path WITHOUT query string so search-engine referrers
 * ?utm_source=... still hit the same redirect.
 */
function emifree_legacy_redirect_map() {
	return array(
		// --- Old WPML /language/<code>/<slug>/ patterns ---
		// German WPML home + section landing slugs.
		'/language/de/'              => '/de/',
		'/language/de/startseite/'   => '/de/',
		'/language/de/produkte/'     => '/de/#products',
		'/language/de/anwendungen/'  => '/de/#applications',
		'/language/de/wissen/'       => '/de/#knowledge',
		'/language/de/technologie/'  => '/de/#technology',
		'/language/de/kontakt/'      => '/de/#contact',
		'/language/de/karriere/'     => '/de/#contact',
		// /language/de/unternehmen/ (= 'company') is the old WPML
		// slug for the About Us landing. The bare /unternehmen/ entry
		// below (in the broken-links-batch block) was added later but
		// its WPML-style twin was missed, so the WPML catch-all
		// swallowed it to /de/. Google still has the German title
		// 'Unternehmen' attached to that URL, and visitors land on
		// the homepage instead of the dedicated About sub-page.
		'/language/de/unternehmen/'  => '/de/wissen/ueber-uns/',
		// /language/de/ueber-uns/ (ASCII-safe variant, same meaning)
		// is the DE twin of the EN /language/en/about/ entry above
		// and follows the same redirect-to-dedicated-sub-page pattern.
		'/language/de/ueber-uns/'    => '/de/wissen/ueber-uns/',
		// --- Old WPML German legal pages → new canonicals ---
		// The new site serves the German legal pages at /de/impressum/,
		// /de/datenschutz/, /de/agb/. /language/de/impressum/ etc. are
		// the OLD WPML-style URLs Google indexed, NOT canonical here.
		// The previous "skip" rationale (source == destination) applied
		// to /de/impressum/ itself, NOT to /language/de/impressum/ —
		// without an explicit map entry the WPML catch-all below routes
		// every /language/de/<anything>/ to /de/ (homepage), which is
		// why Impressum-titled Google results were landing on the home.
		// These need exact-path entries to win before the catch-all.
		'/language/de/impressum/'    => '/de/impressum/',
		'/language/de/datenschutz/'  => '/de/datenschutz/',
		'/language/de/agb/'          => '/de/agb/',
		// English WPML home + section landing slugs.
		'/language/en/'              => '/en/',
		'/language/en/startseite/'   => '/en/',
		'/language/en/products/'     => '/en/#products',
		'/language/en/applications/' => '/en/#applications',
		'/language/en/knowledge/'    => '/en/#knowledge',
		'/language/en/technology/'   => '/en/#technology',
		'/language/en/contact/'      => '/en/#contact',
		'/language/en/impressum/'    => '/impressum/',
		'/language/en/privacy/'      => '/privacy/',
		'/language/en/terms/'        => '/terms/',
		// /language/en/about/ used to fall to the WPML catch-all which
		// sent it to /en/ (homepage root). Now there's a dedicated About
		// sub-page, so route the old URL straight there.
		'/language/en/about/'        => '/en/knowledge/about/',
		// Languages the new site doesn't ship. Routes to /en/ as the
		// closest fallback we'll surface; /de/ would mislead a
		// Polish/Slovak/Czech visitor into a German page.
		// Polish WPML home + section landing slugs. Each entry below
		// was observed as a Google-indexed URL with the Polish title
		// still attached (Google caches the old title through its
		// translate proxy, e.g. emifree-com.translate.goog, even after
		// the underlying URL is replaced). Routing each section to
		// the matching EN anchor keeps the visitor in the same topic
		// instead of dumping them on the homepage.
		'/language/pl/'              => '/en/',
		'/language/pl/start/'        => '/en/',
		'/language/pl/produkty/'     => '/en/#products',
		'/language/pl/zastosowania/' => '/en/#applications',
		'/language/pl/wiedza/'       => '/en/#knowledge',
		'/language/pl/technologia/'  => '/en/#technology',
		'/language/pl/kontakt/'      => '/en/#contact',
		'/language/pl/kariera/'      => '/en/#contact',
		'/language/pl/pobierz/'      => '/en/knowledge/downloads/',
		// Bare /pl/<slug>/ forms (no /language/ prefix), same Polish
		// WPML slugs that Google indexed without the language root.
		'/pl/'                       => '/en/',
		'/pl/zastosowania/'          => '/en/#applications',
		'/pl/produkty/'              => '/en/#products',
		'/pl/kontakt/'               => '/en/#contact',
		'/pl/pobierz/'               => '/en/knowledge/downloads/',
		// Slovak and Czech, same fallback pattern. No section-level
		// entries have been indexed so far, only the language root
		// and one Czech home variant.
		'/language/sk/'              => '/en/',
		'/language/sk/produkty/'     => '/en/#products',
		'/language/sk/aplikacie/'    => '/en/#applications',
		'/language/sk/kontakt/'      => '/en/#contact',
		'/language/cz/'              => '/en/',
		'/language/cz/produkty/'     => '/en/#products',
		'/language/cz/aplikace/'     => '/en/#applications',
		'/language/cz/kontakt/'      => '/en/#contact',
		'/language/cz/domovska-stranka/' => '/en/',
		// --- Old bare-slug English paths (WPML default language) ---
		'/products/'                 => '/en/#products',
		'/applications/'             => '/en/#applications',
		'/careers/'                  => '/en/#contact',
		'/contact'                   => '/en/#contact',
		'/contact/'                  => '/en/#contact',
		'/download_en/'              => '/en/knowledge/downloads/',
		'/mechanical-oil-mist-collector/'   => '/en/#products',
		'/electrostatic-oil-mist-collector/' => '/en/#products',
		'/hello-world/'              => '/blog/',
		// /about/ (no language prefix) was indexed by Google from the
		// old WPML install. The new site serves About Us at
		// /en/knowledge/about/ (dedicated sub-page, not the homepage
		// anchor). 301 there so the index entry collapses to the live
		// page and any future crawl of /about/ resolves cleanly. Bare
		// /about without trailing slash is normalized to /about/ by the
		// lookup at the top of emifree_maybe_redirect_legacy_url().
		'/about/'                    => '/en/knowledge/about/',
		// --- Old bare-slug German paths ---
		'/karriere/'                 => '/de/#contact',
		'/startseite/'               => '/de/',
		// NOTE: /impressum/ is the canonical URL of the new site's
		// English legal page. Removed from the map because sending it
		// 301 to itself is an infinite redirect loop.
		'/download/'                 => '/de/wissen/downloads/',
		'/download/kat_emi_de.pdf'   => '/de/wissen/downloads/',
		// --- Air pressure loss / Druckverlust, keyword URL change (2026-08-25) ---
		// Old slugs 301 to the new keyword-rich canonicals so existing
		// inbound links (chat-shared URLs, indexed pages, bookmarks)
		// keep working and any PageRank transfers.
		'/knowledge/pressure-drop/'         => '/air-pressure-loss-calculator/',
		'/en/knowledge/pressure-drop/'      => '/air-pressure-loss-calculator/',
		'/de/wissen/druckverlust/'          => '/de/luftdruckverlust-rechner/',
		'/de/wissen/pressure-drop/'         => '/de/luftdruckverlust-rechner/',

		// --- 2026-08-31 + 2026-09-08: Google-indexed broken-link batch
		//     (BrokenLinks_cleaned_list.csv, re-audited 2026-09-08).
		// Inbound backlinks from external sites point at URLs the old
		// WooCommerce / multi-language install used. Each row below maps
		// one old URL to the nearest live page on the new site. The
		// Knowledge section's About Us and Downloads surfaces are now
		// their own crawlable sub-pages (built in the September 2026
		// Knowledge subsection URL refactor, see page-knowledge-*.php),
		// so the old /#knowledge anchor targets for those topics have
		// been retargeted to the dedicated sub-pages:
		//   /unternehmen/                → /de/wissen/ueber-uns/  (About Us)
		//   /herunterladen/, /download/* → /<lang>/wissen|knowledge/downloads/
		// Bare product images (/img/*, /wp-content/uploads/*) still
		// point at the products anchor; the new site has no products
		// sub-page, so the homepage anchor remains the best landing.

		// Old WooCommerce product detail pages (English slugs).
		'/product/flexible-spiral-hose/'                                => '/en/#products',
		'/product/mobile-frame-for-electrostatic-oil-mist-collector/'   => '/en/#products',
		'/product/mobile-frame-for-mechanical-oil-mist-collector/'      => '/en/#products',
		'/product/suction-flange-200mm/'                                => '/en/#products',
		'/product/suction-flange-150mm/'                                => '/en/#products',
		'/product/vibration-damper/'                                    => '/en/#products',
		'/product/frame-for-electrostatic-oil-mist-collector-big/'      => '/en/#products',
		'/product/'                                                     => '/en/#products',
		// Old React-app URL for the mechanical product line. Now that
		// the WP page record is seeded by inc/page-seed.php and the
		// /products/mechanical/ template exists, point the legacy
		// redirect at the new dedicated landing page rather than the
		// home-page section.
		'/products/mechanical/'                                         => '/en/products/mechanical/',

		// Old WooCommerce product detail pages (German slugs under /product/).
		'/product/flexibler-spiralschlauch/'                            => '/de/#products',
		'/product/vibrationsdaempfer/'                                  => '/de/#products',

		// Old WooCommerce + WPML product detail pages, Czech + Polish
		// WPML-translated slugs. Google still indexes these with the
		// Czech / Polish title (e.g. 'Mechanický separátor olejové
		// mlhy', 'Elektrostatyczny separator mgły olejowej') even
		// though the underlying URL no longer resolves. Without an
		// exact-path entry here the WPML catch-all sends them to /en/,
		// which is why the visitor lands on the homepage instead of
		// anywhere product-related. Map the two product lines that
		// were indexed (mechanical + electrostatic) for both languages,
		// plus the bare /language/<code>/product/ root in case Google
		// indexed it as a category landing.
		'/language/cs/produkty/mechanicky-separator-olejove-mlhy/'      => '/en/#products',
		'/language/cs/produkty/elektrostaticky-separator-olejove-mlhy/'  => '/en/#products',
		'/language/pl/produkty/mechaniczny-separator-mgly-olejowej/'    => '/en/#products',
		'/language/pl/produkty/elektrostatyczny-separator-mgly-olejowej/' => '/en/#products',
		// Belt-and-suspenders: the bare /product/<slug>/ forms indexed
		// under Czech + Polish slugs (in case Google indexed the
		// translated slug without the /language/<code>/ root).
		'/product/mechanicky-separator-olejove-mlhy/'                   => '/en/#products',
		'/product/elektrostaticky-separator-olejove-mlhy/'              => '/en/#products',
		'/product/mechaniczny-separator-mgly-olejowej/'                 => '/en/#products',
		'/product/elektrostatyczny-separator-mgly-olejowej/'            => '/en/#products',

		// Old German bare-section paths.
		'/produkte/'                                                    => '/de/#products',
		// Old React-app URL for the mechanical product line (DE).
		// Now that the WP page record is seeded by inc/page-seed.php
		// and the /de/produkte/mechanische-filtration/ template
		// exists, point the legacy redirect at the new dedicated
		// landing page rather than the home-page section. Two
		// variants: the old singular slug (still indexed by Google)
		// AND the new plural slug the home-page DE card actually
		// links to today.
		'/produkte/mechanical/'                                         => '/de/produkte/mechanische-filtration/',
		'/de/produkte/mechanical/'                                      => '/de/produkte/mechanische-filtration/',
		'/de/produkte/'                                                 => '/de/#products',
		'/anwendungen/'                                                 => '/de/#applications',
		'/kontakt/'                                                     => '/de/#contact',
		// About/company → /de/wissen/ueber-uns/ (dedicated About sub-page,
		// no longer the homepage anchor).
		'/unternehmen/'                                                 => '/de/wissen/ueber-uns/',

		// Old German product hub pages (different slugs from the
		// English /mechanical-oil-mist-collector/ entries above).
		'/elektrostatischer-oelnebelabscheider/'                        => '/de/#products',
		'/mechanischer-oelnebelabscheider/'                             => '/de/#products',

		// Old German WPML download URL, lands on the dedicated German
		// Downloads sub-page instead of the homepage anchor.
		'/language/de/herunterladen/'                                   => '/de/wissen/downloads/',

		// Downloads, both English and German variants land on the
		// Downloads sub-page inside Knowledge for their respective language.
		'/herunterladen/'                                               => '/de/wissen/downloads/',
		'/download/bdl_eac_de.pdf'                                      => '/de/wissen/downloads/',
		'/download/bdl_eac_en.pdf'                                      => '/en/knowledge/downloads/',
		'/download/kat_emi_pl.pdf'                                      => '/de/wissen/downloads/',

		// English GTC under the old slug.
		'/agb-en/'                                                      => '/terms/',

		// Mobile site + defunct language (ES, the new site doesn't ship Spanish).
		'/m/'                                                           => '/en/',
		'/es/products/'                                                 => '/en/#products',

		// Apple universal links, both URLs in the CSV point to the
		// canonical .well-known location. The target file doesn't exist
		// on the new server yet; create it (empty `{}` is enough for
		// Apple's spec) under WP_ROOT/.well-known/apple-app-site-association
		// to make this redirect land on a 200 instead of a 404.
		'/apple-app-site-association/'                                  => '/.well-known/apple-app-site-association',

		// Contact Form 7 asset (plugin not installed on the new site).
		'/wp-content/plugins/contact-form-7/images/ajax-loader.gif'     => '/',

		// Old product imagery (uploaded 2016-2019, never re-uploaded to
		// the new site), send to the German products section, which
		// is where these images appeared on the old site.
		'/wp-content/uploads/2016/07/Oil-mist-collector_dark-463x350.png' => '/de/#products',
		'/wp-content/uploads/2016/08/blue_square_transparent.png'         => '/de/',
		'/wp-content/uploads/2016/09/ANF200-96x96.png'                    => '/de/#products',
		'/wp-content/uploads/2016/09/ANF200_dim-96x96.png'                => '/de/#products',
		'/wp-content/uploads/2016/09/ANF150-600x600.png'                  => '/de/#products',
		'/wp-content/uploads/2016/10/GST_E2G.png'                         => '/de/#products',
		'/wp-content/uploads/2016/10/GST_E2G-96x96.png'                   => '/de/#products',
		'/wp-content/uploads/2016/10/GST_E2G-600x600.png'                 => '/de/#products',
		'/wp-content/uploads/2019/06/SD-ERA-12H.png'                      => '/de/#products',

		// Old /img/<lang>/ icons, DE and EN preserved per language.
		'/img/de/icon_energieeffizienzEC.jpg'                          => '/de/#products',
		'/img/de/icon_leistung.jpg'                                    => '/de/#products',
		'/img/de/icon_automatisierung.jpg'                             => '/de/#products',
		'/img/en/icon_energieeffizienz.jpg'                            => '/en/#products',
		'/img/en/icon_automatisierung.jpg'                             => '/en/#products',
		'/img/en/icon_leistung.jpg'                                    => '/en/#products',
		'/img/en/icon_selbstreinigung.jpg'                             => '/en/#products',
		'/img/en/eco_filtrationsprinzip.jpg'                           => '/en/#products',
		// Polish: new site doesn't ship PL, falls back to EN per the
		// existing /language/pl/ catch-all convention.
		'/img/pl/icon_automatisierung.png'                             => '/en/#products',
		'/img/pl/icon_selbstreinigung.png'                             => '/en/#products',
		'/img/pl/icon_energieeffizienz.png'                            => '/en/#products',
		'/img/pl/icon_energieeffizienzIE3.jpg'                         => '/en/#products',
		'/img/pl/diagram.jpg'                                          => '/en/#products',
		'/img/pl/eco_filtrationsprinzip.jpg'                           => '/en/#products',
		'/img/pl/earia_filtrationsprinzip.jpg'                         => '/en/#products',
		'/img/pl/earia_beschreibung.jpg'                               => '/en/#products',
	);
}

function emifree_maybe_redirect_legacy_url() {
	if ( is_admin() ) {
		return;
	}
	$emifree_uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$emifree_path = parse_url( $emifree_uri, PHP_URL_PATH );
	if ( ! is_string( $emifree_path ) || '' === $emifree_path ) {
		return;
	}
	// Strip the home subpath so the map entries (e.g. '/products/')
	// match the same URL on a root install and a /wordpress subpath
	// install. The subpath is the directory WP is installed under;
	// '/wordpress/products/' and '/products/' represent the same
	// legacy page in the two setups.
	$emifree_subpath = emifree_home_subpath();
	if ( '' !== $emifree_subpath && 0 === strpos( $emifree_path, $emifree_subpath ) ) {
		$emifree_path = substr( $emifree_path, strlen( $emifree_subpath ) );
	}
	// Normalize: ensure leading slash, strip trailing slash unless
	// the path is just '/'. The map keys are stored with leading
	// slash and trailing slash so every distinct legacy URL the
	// old site indexed has a row.
	$emifree_path = '/' . ltrim( $emifree_path, '/' );
	if ( '/' !== $emifree_path && '/' === substr( $emifree_path, -1 ) ) {
		// Already a trailing slash, keep.
	} elseif ( '/' !== $emifree_path && false === strpos( basename( $emifree_path ), '.' ) ) {
		// Bare path with no extension, add trailing slash so
		// '/products' and '/products/' share one map entry.
		$emifree_path .= '/';
	}
	$emifree_target = null;
	// 1. Exact-path lookup first (most specific match wins).
	$emifree_map = emifree_legacy_redirect_map();
	if ( isset( $emifree_map[ $emifree_path ] ) ) {
		$emifree_target = $emifree_map[ $emifree_path ];
	} elseif ( preg_match( '#^/language/([a-z]{2})/(?:.+)/?$#i', $emifree_path, $emifree_match ) ) {
		// 2. WPML catch-all: any /language/<code>/<anything>/ that the
		// map didn't catch. The old site had a product detail page
		// per language under /language/<code>/product/<slug>/ and
		// /language/<code>/<anything>/ for misc. landing pages. The
		// new site doesn't ship detail pages, every visitor lands
		// on the single landing page for their language. EN / DE are
		// the two languages the new site actually ships; everything
		// else falls back to /en/ as the closest language we'll
		// surface to a Polish / Slovak / Czech / Hungarian visitor.
		$emifree_code = strtolower( $emifree_match[1] );
		if ( 'de' === $emifree_code ) {
			$emifree_target = '/de/';
		} else {
			// 'en' and any other code land on /en/.
			$emifree_target = '/en/';
		}
	}
	if ( null === $emifree_target ) {
		return;
	}
	// Self-loop guard: never 301 a URL to itself. The map should not
	// contain entries where source == destination, but a defensive
	// check here prevents ERR_TOO_MANY_REDIRECTS if a future entry
	// drifts in. Compare the bare path (no fragment, no query) so a
	// map entry like '/products/' => '/products/' or
	// '/products/' => '/products/#section' is caught. The
	// fragment-stripping is what makes '/products/' => '/products/'
	// a loop even though comparison on the full target would diverge.
	$emifree_target_path = (string) parse_url( $emifree_target, PHP_URL_PATH );
	$emifree_request_path = $emifree_path;
	// Strip the home subpath from the request path so the comparison
	// matches e.g. '/wordpress/products/' against '/products/' when
	// the home subpath is '/wordpress'.
	if ( '' !== $emifree_subpath && 0 === strpos( $emifree_request_path, $emifree_subpath ) ) {
		$emifree_request_path = substr( $emifree_request_path, strlen( $emifree_subpath ) ) ?: '/';
	}
	$emifree_request_path = '/' . ltrim( $emifree_request_path, '/' );
	if ( $emifree_target_path === $emifree_request_path ) {
		return;
	}
	// Pass query string through so campaign tags survive the 301.
	$emifree_query = parse_url( $emifree_uri, PHP_URL_QUERY );
	if ( is_string( $emifree_query ) && '' !== $emifree_query ) {
		$emifree_target .= '?' . $emifree_query;
	}
	wp_safe_redirect( home_url( $emifree_target ), 301 );
	exit;
}
add_action( 'template_redirect', 'emifree_maybe_redirect_legacy_url', 1 );

/**
 * Default-language redirect, /  →  /de/.
 *
 * German is the primary language of this site (primary market is
 * Germany, traffic skews German). A fresh visitor with no
 * emifree_lang cookie who hits the bare homepage is bounced to
 * /de/ via a 301 permanent redirect. 301 is correct here, this
 * is a permanent flip, not a temporary routing decision, and
 * transfers any existing PageRank from / to /de/.
 *
 * The redirect only fires when:
 *   - the request URI is the bare homepage (or its /index.php
 *     alternate), so /impressum/, /blog/, /en/, /de/, etc. are
 *     untouched, and
 *   - the user does not have an emifree_lang=en cookie, so any
 *     English user who explicitly opted into English keeps seeing
 *     English on subsequent visits (the language switcher writes
 *     the cookie AND navigates to /en/).
 *
 * Priority 5 fires before the homepage template dispatcher at
 * priority 10, so the redirect wins when both could apply.
 */
function emifree_maybe_redirect_home_to_de() {
	if ( is_admin() ) {
		return;
	}
	$emifree_uri  = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$emifree_path = parse_url( $emifree_uri, PHP_URL_PATH );
	// Only the bare homepage, both with and without trailing slash,
	// plus the /index.php alternate URL WordPress may serve. On a
	// subpath install (home at /wordpress), also accept /wordpress
	// and /wordpress/index.php, those are THIS site's bare
	// homepage, not /wordpress/impressum/ or similar.
	$emifree_home       = emifree_home_subpath();
	$emifree_allowlist  = array( '', '/', '/index.php' );
	if ( '' !== $emifree_home ) {
		$emifree_allowlist[] = $emifree_home;
		$emifree_allowlist[] = $emifree_home . '/';
		$emifree_allowlist[] = $emifree_home . '/index.php';
	}
	if ( ! in_array( rtrim( (string) $emifree_path, '/' ), $emifree_allowlist, true ) ) {
		return;
	}
	// Don't redirect users who have opted into another language (cookie
	// opt-in). The classic decides the bare homepage's language from this
	// cookie first and from the browser's Accept-Language header second;
	// this line still sends everyone else to /de/, which is a known
	// difference — see the framework note on the homepage redirect.
	if ( isset( $_COOKIE['emifree_lang'] ) ) {
		$emifree_cookie_lang = strtolower( sanitize_text_field( wp_unslash( $_COOKIE['emifree_lang'] ) ) );
		if ( 'en' === $emifree_cookie_lang || 'es' === $emifree_cookie_lang ) {
			return;
		}
	}
	wp_safe_redirect( home_url( '/de/' ), 301 );
	exit;
}
add_action( 'template_redirect', 'emifree_maybe_redirect_home_to_de', 5 );

function emifree_register_blog_query_var( $vars ) {
	$vars[] = 'emifree_blog';
	$vars[] = 'emifree_blog_slug';
	$vars[] = 'emifree_blog_lang';
	return $vars;
}
add_filter( 'query_vars', 'emifree_register_blog_query_var' );

function emifree_route_blog_template() {
	$emifree_blog_mode = get_query_var( 'emifree_blog' );
	if ( ! $emifree_blog_mode ) {
		return;
	}
	$emifree_is_de = ( 'de' === get_query_var( 'emifree_blog_lang' ) );

	if ( 'index' === $emifree_blog_mode ) {
		$emifree_template_name = $emifree_is_de ? 'page-blog-de.php' : 'page-blog.php';
	} elseif ( 'post' === $emifree_blog_mode ) {
		$emifree_template_name = $emifree_is_de ? 'page-blog-post-de.php' : 'page-blog-post.php';
	} else {
		return;
	}
	add_filter(
		'template_include',
		static function ( $template ) use ( $emifree_template_name ) {
			$emifree_target = locate_template( $emifree_template_name );
			return $emifree_target ? $emifree_target : $template;
		}
	);
}
add_action( 'template_redirect', 'emifree_route_blog_template' );

/* -------------------------------------------------------------------------
 * /knowledge/ route, Knowledge hub + tools.
 *
 * Same plumbing pattern as /blog/: virtual rewrite rules (no Page record
 * needed in wp_posts), query-var filter, and template_redirect dispatcher
 * that swaps in the right template file based on mode + lang.
 *
 * Routes:
 *   /knowledge/            → emifree_knowledge=index            (EN hub)
 *   /knowledge/{slug}/     → emifree_knowledge=post&slug=    (EN tool)
 *   /de/wissen/            → emifree_knowledge=index&lang=de    (DE hub)
 *   /de/wissen/{slug}/     → emifree_knowledge=post&slug=&lang=de (DE tool)
 *
 * Slugs currently registered: ductulator. Future tools (PDF library,
 *   glossary, sizing guides, etc.) add their slug to the whitelist
 *   in page-knowledge-ductulator.php / page-knowledge-ductulator-de.php.
 *
 * The DE slug for the hub is "wissen" (not "knowledge") per the
 * parallel established by the existing nav (inc/nav.php line 59).
 * The DE slug for tools stays the English word (e.g. "ductulator")
 * because there's no clean German equivalent for the domain term.
 * ------------------------------------------------------------------------- */

function emifree_register_knowledge_route() {
	add_rewrite_rule(
		'^knowledge/?$',
		'index.php?emifree_knowledge=index',
		'top'
	);
	add_rewrite_rule(
		'^knowledge/([^/]+)/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=$matches[1]',
		'top'
	);
	// English (en) knowledge routes, /en/knowledge/ is the canonical
	// URL the "Open Our Free Engineering Tools" CTA on /en/ points at
	// (and the same shape other section links use, e.g. /en/#products).
	add_rewrite_rule(
		'^en/knowledge/?$',
		'index.php?emifree_knowledge=index&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^en/knowledge/(?!insights$|about$|downloads$|tools$|hepa-filters-cnc-industrial-workshops$)([^/]+)/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=$matches[1]&emifree_knowledge_lang=en',
		'top'
	);
	// German (de) knowledge routes, hub slug is "wissen" to match the
	// existing DE nav label; tool slugs stay English (e.g. "ductulator").
	add_rewrite_rule(
		'^de/wissen/?$',
		'index.php?emifree_knowledge=index&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/(?!insights$|ueber-uns$|downloads$|tools$|hepa-filter-cnc-industrielle-werkstaetten$)([^/]+)/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=$matches[1]&emifree_knowledge_lang=de',
		'top'
	);
	// /de/knowledge/, explicit-German alias for /de/wissen/ so the
	// German-translated nav label and any inbound /de/knowledge/
	// URLs resolve to the same content. "knowledge" isn't a German
	// word, but English-speaking editors and inbound links use it.
	add_rewrite_rule(
		'^de/knowledge/?$',
		'index.php?emifree_knowledge=index&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/knowledge/(?!insights$|ueber-uns$|downloads$|tools$|hepa-filter-cnc-industrielle-werkstaetten$)([^/]+)/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=$matches[1]&emifree_knowledge_lang=de',
		'top'
	);
	// New SEO-targeted canonical slugs (keyword-rich). These are the
	// canonical URLs as of 2026-08-25, the legacy /knowledge/pressure-drop/
	// and /de/wissen/druckverlust/ URLs 301 to them via
	// emifree_legacy_redirect_map().
	add_rewrite_rule(
		'^air-pressure-loss-calculator/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=air-pressure-loss-calculator',
		'top'
	);
	add_rewrite_rule(
		'^en/air-pressure-loss-calculator/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=air-pressure-loss-calculator&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^de/luftdruckverlust-rechner/?$',
		'index.php?emifree_knowledge=post&emifree_knowledge_slug=luftdruckverlust-rechner&emifree_knowledge_lang=de',
		'top'
	);

	// Knowledge subsection routes. As of 2026-09 the Knowledge hub
	// at /en/knowledge/ (DE twin /de/wissen/) carries 3 JS-driven
	// tabs — Industry Insights (blog), About Us, Downloads — plus a
	// Free Tools entry point. The hub's tab content was previously
	// only reachable via /en/knowledge/ itself, which conflated all
	// four themes under one URL and split no SEO signal between them.
	//
	// Each subsection now has its own crawlable URL:
	//   /en/knowledge/insights/    (EN Industry Insights landing)
	//   /en/knowledge/about/       (EN About Us landing)
	//   /en/knowledge/downloads/   (EN Product Brochures landing)
	//   /en/knowledge/tools/       (EN Free Engineering Tools landing)
	//   /de/wissen/insights/       (DE Branchen-Insights)
	//   /de/wissen/ueber-uns/      (DE Über uns, uses ASCII-safe slug)
	//   /de/wissen/downloads/      (DE Produktbroschüren)
	//   /de/wissen/tools/          (DE Werkzeuge)
	//
	// Why ASCII-only DE slugs: umlauts in DE URLs work in modern
	// browsers but break in copy/paste, share dialogs, and some
	// analytics tools (utm parameters anchored to URL strings).
	// /ueber-uns/ follows the ASCII-convention used elsewhere in
	// the German site (/wissen/, /luftdruckverlust-rechner/, etc.).
	//
	// These rules are emitted at 'top' priority, before the broad
	// ^en/knowledge/([^/]+)/?$ tool rule above. That broad
	// rule would otherwise match "insights" and try to dispatch
	// it as a tool slug, hitting the 404 fallback in the
	// dispatcher. 'top' priority + explicit patterns below win.
	//
	// The same pattern is used for the HEPA Filters article landing
	// added on 2026-10-14: a top-priority explicit rule for both
	// languages, plus a corresponding entry in
	// $emifree_subsection_templates below so the dispatcher can
	// resolve the slug to a template. The DE slug
	// (hepa-filter-cnc-industrielle-werkstaetten) is ASCII-safe,
	// mirroring /de/wissen/ueber-uns/.
	add_rewrite_rule(
		'^en/knowledge/insights/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=insights&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^en/knowledge/about/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=about&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^en/knowledge/downloads/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=downloads&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^en/knowledge/tools/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=tools&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/insights/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=insights&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/ueber-uns/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=ueber-uns&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/downloads/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=downloads&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/tools/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=tools&emifree_knowledge_lang=de',
		'top'
	);
	add_rewrite_rule(
		'^en/knowledge/hepa-filters-cnc-industrial-workshops/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=hepa-filters-cnc-industrial-workshops&emifree_knowledge_lang=en',
		'top'
	);
	add_rewrite_rule(
		'^de/wissen/hepa-filter-cnc-industrielle-werkstaetten/?$',
		'index.php?emifree_knowledge=subsection&emifree_knowledge_slug=hepa-filter-cnc-industrielle-werkstaetten&emifree_knowledge_lang=de',
		'top'
	);
}
add_action( 'init', 'emifree_register_knowledge_route' );

/**
 * One-shot flush trigger for the knowledge-route register.
 *
 * Mirrors inc/products-page-routes.php's flush pattern: when
 * EMIFREE_KNOWLEDGE_ROUTES_VERSION changes, the next init pass
 * registers the new rules and then schedules this flush at
 * priority 99 (after every other init listener has registered
 * their own rules). flush_rewrite_rules() is called with $hard
 * = false so the .htaccess isn't rewritten — the rules live in
 * the `rewrite_rules` DB option and that's the only place that
 * needs a refresh. The version is updated at the same point so
 * the flush runs exactly once per version bump.
 */
function emifree_flush_rewrite_rules_for_knowledge_routes() {
	$emifree_version = (string) get_option( 'emifree_knowledge_routes_version', '' );
	if ( $emifree_version === (string) EMIFREE_KNOWLEDGE_ROUTES_VERSION ) {
		return;
	}
	update_option( 'emifree_knowledge_routes_version', (string) EMIFREE_KNOWLEDGE_ROUTES_VERSION, false );
	flush_rewrite_rules( false );
}
add_action( 'init', 'emifree_flush_rewrite_rules_for_knowledge_routes', 99 );

function emifree_register_knowledge_query_var( $vars ) {
	$vars[] = 'emifree_knowledge';
	$vars[] = 'emifree_knowledge_slug';
	$vars[] = 'emifree_knowledge_lang';
	return $vars;
}
add_filter( 'query_vars', 'emifree_register_knowledge_query_var' );

function emifree_route_knowledge_template() {
	$emifree_knowledge_mode = get_query_var( 'emifree_knowledge' );
	if ( ! $emifree_knowledge_mode ) {
		return;
	}
	$emifree_is_de = ( 'de' === get_query_var( 'emifree_knowledge_lang' ) );

	if ( 'index' === $emifree_knowledge_mode ) {
		$emifree_template_name = $emifree_is_de ? 'page-knowledge-de.php' : 'page-knowledge.php';
	} elseif ( 'subsection' === $emifree_knowledge_mode ) {
		// SEO-dedicated sub-pages: each Knowledge hub tab now has its
		// own crawlable URL (insights / about / downloads / tools).
		// Whitelist the slug set so an unknown subsection falls
		// through to WP's 404 rather than rendering empty markup.
		// DE twin of "about" uses the slug "ueber-uns" (ASCII-safe).
		$emifree_subsection_templates = array(
			'insights'  => array( 'page-knowledge-insights.php',  'page-knowledge-insights-de.php' ),
			'about'     => array( 'page-knowledge-about.php',     'page-knowledge-about-de.php' ),
			'downloads' => array( 'page-knowledge-downloads.php', 'page-knowledge-downloads-de.php' ),
			'tools'     => array( 'page-knowledge-tools.php',     'page-knowledge-tools-de.php' ),
			// DE-side alias: 'about' is the URL the German nav uses
			// as /de/wissen/ueber-uns/, mapped to the same template.
			'ueber-uns' => array( 'page-knowledge-about.php',     'page-knowledge-about-de.php' ),
			// HEPA filter article, EN + DE share the same template
			// pair with a per-language slug. The principal hero's
			// "HEPA filter" chip points at these URLs.
			'hepa-filters-cnc-industrial-workshops'     => array( 'page-hepa-filters.php', 'page-hepa-filters-de.php' ),
			'hepa-filter-cnc-industrielle-werkstaetten' => array( 'page-hepa-filters.php', 'page-hepa-filters-de.php' ),
		);
		$emifree_subsection_slug = get_query_var( 'emifree_knowledge_slug' );
		if ( ! isset( $emifree_subsection_templates[ $emifree_subsection_slug ] ) ) {
			return;
		}
		$emifree_pair            = $emifree_subsection_templates[ $emifree_subsection_slug ];
		$emifree_template_name   = $emifree_is_de ? $emifree_pair[1] : $emifree_pair[0];
	} elseif ( 'post' === $emifree_knowledge_mode ) {
		// Per-slug dispatch. The rewrite rules above already accept
		// any non-slash string as the slug; this map picks the
		// matching template pair. Unknown slugs fall through and
		// return WP's normal 404, the per-shim whitelists
		// ($emifree_known_tools) provide a second layer of 404
		// defense with friendlier "Tool not found" copy.
		$emifree_knowledge_slug = get_query_var( 'emifree_knowledge_slug' );
		$emifree_tool_templates = array(
			'ductulator'    => array( 'page-knowledge-ductulator.php', 'page-knowledge-ductulator-de.php' ),
			// Legacy slugs kept for 301 compatibility (see
			// emifree_legacy_redirect_map below). Both redirect to
			// the new keyword-rich canonical slugs.
			'pressure-drop' => array( 'page-knowledge-pressure-drop.php', 'page-knowledge-druckverlust-de.php' ),
			'druckverlust'  => array( 'page-knowledge-pressure-drop.php', 'page-knowledge-druckverlust-de.php' ),
			// New SEO-targeted canonical slugs, keyword in URL.
			'air-pressure-loss-calculator' => array( 'page-knowledge-pressure-drop.php', 'page-knowledge-druckverlust-de.php' ),
			'luftdruckverlust-rechner'     => array( 'page-knowledge-pressure-drop.php', 'page-knowledge-druckverlust-de.php' ),
		);
		if ( ! isset( $emifree_tool_templates[ $emifree_knowledge_slug ] ) ) {
			return;
		}
		$emifree_pair = $emifree_tool_templates[ $emifree_knowledge_slug ];
		$emifree_template_name = $emifree_is_de ? $emifree_pair[1] : $emifree_pair[0];
	} else {
		return;
	}
	add_filter(
		'template_include',
		static function ( $template ) use ( $emifree_template_name ) {
			$emifree_target = locate_template( $emifree_template_name );
			return $emifree_target ? $emifree_target : $template;
		}
	);
}
add_action( 'template_redirect', 'emifree_route_knowledge_template' );

/**
 * Per-section JS enqueuer.
 *
 * Template parts call emifree_enqueue_section_script( 'products' ) at
 * the top, before any output. Scripts are loaded in the footer. The
 * is_admin() guard prevents loading on WP admin screens where
 * front-page.php isn't used.
 */
function emifree_enqueue_section_script( $emifree_section_slug ) {
	if ( is_admin() ) {
		return;
	}
	$emifree_section_handle = 'emifree-section-' . sanitize_key( $emifree_section_slug );
	$emifree_section_path   = get_template_directory() . '/assets/js/sections/' . sanitize_key( $emifree_section_slug ) . '.js';
	if ( file_exists( $emifree_section_path ) ) {
		wp_enqueue_script(
			$emifree_section_handle,
			get_template_directory_uri() . '/assets/js/sections/' . sanitize_key( $emifree_section_slug ) . '.js',
			array(),
			EMIFREE_THEME_VERSION,
			true
		);
	}

	// Product-section prefill template, only emitted when the
	// products section is actually being loaded, so other section
	// scripts don't carry unused localize data. The {product}
	// placeholder is substituted with the human label from
	// data-emifree-inquiry-label at CTA-click time in products.js.
	//
	// Both EN + DE strings live here (rather than a translated
	// .mo file) because the template is short and tightly coupled
	// to this section, keeping it inline avoids a separate
	// gettext load and a translation context.
	if ( 'products' === $emifree_section_slug && function_exists( 'emifree_get_lang' ) ) {
		$emifree_prefill_en = "I would like a quote for {product}.\n\n";
		$emifree_prefill_de = "Ich möchte ein Angebot für {product} anfordern.\n\n";
		$emifree_prefill    = 'de' === emifree_get_lang() ? $emifree_prefill_de : $emifree_prefill_en;
		wp_localize_script(
			$emifree_section_handle,
			'emifreeProducts',
			array(
				'prefillPrefix' => $emifree_prefill,
			)
		);
	}
}

/**
 * Contact section, localizes the AJAX endpoint + nonce alongside the
 * per-section JS, then enqueues the script.
 *
 * Used by template-parts/section-contact.php. Distinct from
 * emifree_enqueue_section_script() because we need wp_localize_script()
 * to expose ajaxUrl/nonce to the JS, which the generic helper doesn't.
 *
 * Mirrors the localized strings used in the React source:
 *  - Success: "Message sent successfully! We'll get back to you as soon as possible."
 *  - Error:   a friendly fallback (real validation messages come from
 *    the server with per-field details).
 */
function emifree_enqueue_contact_script() {
	if ( is_admin() ) {
		return;
	}
	$emifree_handle = 'emifree-section-contact';
	$emifree_path   = get_template_directory() . '/assets/js/sections/contact.js';
	if ( ! file_exists( $emifree_path ) ) {
		return;
	}
	wp_enqueue_script(
		$emifree_handle,
		get_template_directory_uri() . '/assets/js/sections/contact.js',
		array(),
		EMIFREE_THEME_VERSION,
		true
	);
	wp_localize_script(
		$emifree_handle,
		'emifreeContact',
		array(
			'ajaxUrl'    => admin_url( 'admin-ajax.php' ) . '?action=send_contact',
			'nonce'      => wp_create_nonce( 'emifree_contact' ),
			'successMsg' => __( 'Message sent successfully! We\'ll get back to you as soon as possible.', 'emifree-theme' ),
			'errorMsg'   => __( 'Something went wrong. Please try again or email us directly.', 'emifree-theme' ),
			// Quote prefill: when a product page (e.g. Mechanical)
			// links to /<lang>/?quote=<slug>#contact, contact.js reads
			// the slug, looks it up here, and dispatches the same
			// emifree:prefill-contact event the home-page product CTAs
			// fire. Keyed by slug; each value carries both the EN and
			// DE label+message so a single ?quote= link works for both
			// language trees. The label is what the email subject
			// prefix uses (filtered by slug on the server side); the
			// message is what gets prepended to the textarea.
			'prefillMessages' => emifree_contact_prefill_messages(),
		)
	);
}

/**
 * Run the three Tier 1 antispam checks against the current $_POST +
 * $_SERVER and return either true (pass) or a WP_Error.
 *
 * Why a pure function instead of inlined checks in the AJAX handler?
 *
 *   - Lets the browser-driven tests/ tests/antispam-test.php harness
 *     exercise each check in isolation, without going through
 *     admin-ajax.php or paying the side-effects of wp_mail().
 *
 *   - Allows future checks (reCAPTCHA v3, hCaptcha, Tier 2 IP block-list)
 *     to be added as additional `is_wp_error()` branches without
 *     touching the AJAX handler.
 *
 * The checks, in cheap-to-expensive order:
 *
 *   1. Honeypot field ('website_url'). Real humans never fill it
 *      because it's positioned off-screen via the template's inline
 *      CSS (position: absolute; left: -9999px) and given
 *      tabindex="-1" + aria-hidden="true". Volume bots reflexively
 *      fill every visible field; this one rejects them.
 *
 *      NOTE: this check is CLASSIC-PATH ONLY. The Elementor Pro atomic
 *      form has no honeypot field type (there is no honeypot element
 *      anywhere in elementor-pro/modules/atomic-form) and its only
 *      built-in option, Akismet, is inactive on this site (the plugin
 *      is not installed and no API key is set, so the akismet-enabled
 *      prop does not even exist in the atomic form's schema). /en/ and
 *      /de/ are hand-written PHP forms, not Elementor forms, so the
 *      classic path keeps its own honeypot check here.
 *
 *   2. Submission timing. The 'emifree_ts' hidden field holds
 *      seconds-since-epoch at page-load time (set by contact.js on
 *      DOMContentLoaded). Reject submissions where:
 *        (now - ts) < min   → instant-fire bots (nonce scraped, then
 *                            immediately POSTed)
 *        (now - ts) > max   → stale-form-replay attacks (attacker
 *                            fetches a nonce once and tries to reuse
 *                            it days later)
 *      Defaults are configurable via wp-config constants:
 *        EMIFREE_CONTACT_MIN_SECONDS (default 3)
 *        EMIFREE_CONTACT_MAX_SECONDS (default 3600 = 1 hour)
 *
 *   3. Per-IP rate limit. Counter stored in a WP transient keyed by
 *      the SHA-256 of the request IP. Caps submissions per IP per
 *      EMIFREE_CONTACT_RATE_WINDOW (default 1 hour) at
 *      EMIFREE_CONTACT_RATE_MAX (default 3). Kills scripted spam
 *      bursts on the 4th attempt.
 *
 * All three checks return the same generic user-facing error message
 * so an attacker can't distinguish which check failed (otherwise they'd
 * tune their bot to defeat whichever check I add next). The internal
 * WP_Error CODE (honeypot, ts_missing, ts_out_of_range, rate_limited)
 * is preserved for diagnostics / tests and is NOT shown to the user.
 *
 * @return true|WP_Error
 */
function emifree_check_contact_antispam() {
	/*
	 * The timing window + the per-IP rate limit live in the shared core
	 * (emifree_contact_antispam_core() in inc/atomic-form.php) so that
	 * the classic AJAX handler and the Elementor Pro atomic form run
	 * exactly the same rules.
	 *
	 * The honeypot check is NOT part of the shared core any more: the
	 * Pro atomic form has no honeypot field type (and no Akismet, see
	 * the note above), while the classic form is a hand-written PHP
	 * form whose honeypot is the only volume-bot defence it has. The
	 * error codes, messages and status codes are unchanged.
	 */
	$emifree_honeypot = isset( $_POST['website_url'] )
		? trim( (string) wp_unslash( $_POST['website_url'] ) )
		: '';
	if ( '' !== $emifree_honeypot ) {
		return new WP_Error(
			'honeypot',
			__( 'Submission could not be processed. Please try again.', 'emifree-theme' ),
			array( 'status' => 400 )
		);
	}

	$emifree_ts_raw = isset( $_POST['emifree_ts'] ) ? (string) wp_unslash( $_POST['emifree_ts'] ) : '';

	return emifree_contact_antispam_core( $emifree_ts_raw );
}

/**
 * AJAX handler for the Contact form.
 *
 * Accepts (POST): action=send_contact, emifree_contact_nonce, name,
 * email, company, message. Sends wp_mail() to the recipient from
 * inc/contact.php and returns a JSON response.
 *
 * Registers for both logged-in and anonymous visitors via the two
 * add_action() calls below, wp_ajax_nopriv_* is the no-auth variant.
 */
function emifree_handle_contact_submit() {
	if ( ! isset( $_POST['emifree_contact_nonce'] )
		|| ! wp_verify_nonce(
			sanitize_text_field( wp_unslash( $_POST['emifree_contact_nonce'] ) ),
			'emifree_contact'
		)
	) {
		wp_send_json_error(
			array( 'message' => __( 'Security check failed. Please reload the page and try again.', 'emifree-theme' ) ),
			403
		);
	}

	$emifree_antispam = emifree_check_contact_antispam();
	if ( is_wp_error( $emifree_antispam ) ) {
		$emifree_code = (int) $emifree_antispam->get_error_data( 'status' );
		if ( $emifree_code < 100 ) {
			$emifree_code = 400;
		}
		wp_send_json_error(
			array( 'message' => $emifree_antispam->get_error_message() ),
			$emifree_code
		);
	}

	$emifree_name    = isset( $_POST['name'] )    ? sanitize_text_field( wp_unslash( $_POST['name'] ) )          : '';
	$emifree_email   = isset( $_POST['email'] )   ? sanitize_email( wp_unslash( $_POST['email'] ) )               : '';
	$emifree_company = isset( $_POST['company'] ) ? sanitize_text_field( wp_unslash( $_POST['company'] ) )         : '';
	$emifree_message = isset( $_POST['message'] ) ? sanitize_textarea_field( wp_unslash( $_POST['message'] ) )     : '';

	// Product-of-interest tag, populated by contact.js when the
	// visitor clicks a product-section "Request Quote" CTA. The slug
	// is whitelisted against the three known product keys; anything
	// else is dropped (defensive: a malicious client could send
	// anything). The label comes from the same data-emifree-inquiry-
	// label attribute the client read, sanitized + control-char-
	// stripped + length-capped before being embedded into the email
	// subject + body (where it ends up inside SMTP envelope).
	$emifree_product_slug  = isset( $_POST['product'] )       ? sanitize_text_field( wp_unslash( $_POST['product'] ) )       : '';
	$emifree_product_label = isset( $_POST['product_label'] ) ? sanitize_text_field( wp_unslash( $_POST['product_label'] ) ) : '';
	$emifree_allowed_products = array( 'mechanical', 'electrostatic', 'dust' );
	if ( ! in_array( $emifree_product_slug, $emifree_allowed_products, true ) ) {
		$emifree_product_slug = '';
	}
	// Strip control characters before embedding in email headers.
	$emifree_product_label = preg_replace( '/[\x00-\x1F\x7F]/', '', $emifree_product_label );
	if ( strlen( $emifree_product_label ) > 60 ) {
		$emifree_product_label = substr( $emifree_product_label, 0, 60 );
	}
	$emifree_has_product = '' !== $emifree_product_slug && '' !== $emifree_product_label;

	// Server-side re-validation, never trust the client.
	$emifree_errors = array();
	if ( strlen( $emifree_name ) < 2 ) {
		$emifree_errors['name'] = __( 'Name must be at least 2 characters.', 'emifree-theme' );
	}
	if ( ! is_email( $emifree_email ) ) {
		$emifree_errors['email'] = __( 'Please enter a valid email address.', 'emifree-theme' );
	}
	if ( strlen( $emifree_company ) < 2 ) {
		$emifree_errors['company'] = __( 'Company name must be at least 2 characters.', 'emifree-theme' );
	}
	if ( strlen( $emifree_message ) < 10 ) {
		$emifree_errors['message'] = __( 'Message must be at least 10 characters.', 'emifree-theme' );
	}
	if ( ! empty( $emifree_errors ) ) {
		wp_send_json_error(
			array(
				'message' => __( 'Please correct the highlighted fields.', 'emifree-theme' ),
				'fields'  => $emifree_errors,
			),
			400
		);
	}

	require_once get_template_directory() . '/inc/contact.php';
	$emifree_recipient = emifree_contact_recipient_email();
	// Subject prefix is the site name; the optional [Product] tag is
	// inserted between the prefix and the rest when the visitor
	// arrived via a product-section CTA. Inbox-filterable as
	// "[Emifree] [Mechanical Filtration]" so triage is a one-click
	// mailbox search.
	$emifree_subject   = sprintf(
		'[%s]%s New contact form submission from %s',
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		$emifree_has_product ? ' [' . $emifree_product_label . ']' : '',
		$emifree_name
	);

	// Body: when the product tag is set, prepend a "Product of
	// interest: X" line so the recipient sees the product name even
	// if their mail client collapses/truncates the subject line.
	$emifree_body  = '';
	if ( $emifree_has_product ) {
		$emifree_body .= sprintf( "Product of interest: %s\n", $emifree_product_label );
	}
	$emifree_body .= sprintf(
		"Name:    %s\nEmail:   %s\nCompany: %s\n\nMessage:\n%s\n",
		$emifree_name,
		$emifree_email,
		$emifree_company,
		$emifree_message
	);
	$emifree_body .= sprintf(
		"\n--\nSent: %s\nIP:   %s\nUA:   %s",
		current_time( 'mysql' ),
		isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '-',
		isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '-'
	);

	$emifree_headers = array( 'Reply-To: ' . $emifree_name . ' <' . $emifree_email . '>' );

	// Capture PHPMailer exceptions so we can log the real SMTP failure
	// (auth, TLS handshake, RCPT TO rejection, etc.) instead of just
	// knowing wp_mail() returned false. phpmailer_init fires BEFORE
	// wp_mail() sends, so we attach the exception handler there.
	$emifree_phpmailer_error = null;
	add_action( 'phpmailer_init', function ( $emifree_phpmailer ) use ( &$emifree_phpmailer_error ) {
		$emifree_phpmailer_error = null;
		$emifree_phpmailer->SMTPDebug   = 2; // client + server transcript
		$emifree_phpmailer->Debugoutput = function ( $emifree_str, $emifree_level ) use ( &$emifree_phpmailer_error ) {
			// Collect the full SMTP transcript; final line usually
			// contains the rejection reason (535 auth, 553 envelope,
			// certificate errors, etc.).
			$emifree_phpmailer_error .= trim( (string) $emifree_str ) . "\n";
			error_log( '[emifree-contact-smtp] ' . trim( (string) $emifree_str ) );
		};
	}, 1 );

	$emifree_sent = wp_mail( $emifree_recipient, $emifree_subject, $emifree_body, $emifree_headers );

	if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
		// Trace every submission in debug mode so admins can confirm the
		// handler ran even when the SMTP transport silently drops mail.
		// (Hospitals/clinics/test installs often have no MTA at all; the
		// log is the only durable record.)
		error_log( sprintf(
			'[emifree-contact] attempt: to=%s subject="%s" sent=%s',
			$emifree_recipient,
			$emifree_subject,
			$emifree_sent ? 'true' : 'false'
		) );
	}

	if ( ! $emifree_sent ) {
		// Don't leak server config to the form. Log internally; tell
		// the user to email us directly (the recipient address is shown
		// in the contact-info cards just above the form).
		//
		// Always log the full submission body on failure, even when
		// WP_DEBUG is off. The form's user-facing error banner says
		// "we couldn't send your message automatically, please email
		// us directly"; this log line gives the admin the actual
		// message so they can recover it. PII exposure is acceptable
		// because only the site admin sees the PHP error log, and the
		// alternative is losing genuine customer enquiries.
		//
		// If the phpmailer_init hook above captured an SMTP transcript
		// (auth failure, TLS handshake, RCPT rejection), surface it
		// here so the admin can see the actual server response, not
		// just "wp_mail() returned false".
		if ( null !== $emifree_phpmailer_error && '' !== $emifree_phpmailer_error ) {
			error_log( '[emifree-contact] SMTP transcript at failure: ' . $emifree_phpmailer_error );
		}
		error_log( sprintf(
			"[emifree-contact] wp_mail() failed, submission to %s discarded from SMTP. Body follows:\n%s",
			$emifree_recipient,
			$emifree_body
		) );
		if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
			error_log( '[emifree-contact] wp_mail() failed for recipient: ' . $emifree_recipient );
		}
		wp_send_json_error(
			array( 'message' => __( 'We couldn\'t send your message automatically. Please email us directly at info@emifree.com.', 'emifree-theme' ) ),
			500
		);
	}

	wp_send_json_success(
		array( 'message' => __( 'Message sent successfully! We\'ll get back to you as soon as possible.', 'emifree-theme' ) )
	);
}
add_action( 'wp_ajax_send_contact', 'emifree_handle_contact_submit' );
add_action( 'wp_ajax_nopriv_send_contact', 'emifree_handle_contact_submit' );