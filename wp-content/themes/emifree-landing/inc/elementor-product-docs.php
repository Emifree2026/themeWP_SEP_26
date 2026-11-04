<?php
/**
 * Elementor documents behind the product routes.
 *
 * The six product pages are WordPress pages, seeded by
 * inc/page-seed.php, whose `post_name` is exactly the slug the
 * virtual route matches (inc/products-page-routes.php):
 *
 *   /products/mechanical/                  → page "mechanical"        (EN)
 *   /en/products/mechanical/               → same page, via the route
 *   /produkte/mechanische-filtration/      → page "mechanische-filtration" (DE)
 *   /de/produkte/mechanische-filtration/   → same page, via the route
 *
 * The Elementor document lives in that page's `_elementor_data`, so
 * the marketing team opens the page in Elementor and edits it. Both
 * URLs render the same document.
 *
 * The shim templates (page-products-*.php) keep emitting the SEO
 * block (canonical, hreflang pair, JSON-LD) and the header/footer,
 * and delegate the body to emifree_render_product_body(), which
 * renders the Elementor document when there is one and falls back to
 * the PHP partial when there is not.
 *
 * Required from functions.php after inc/page-seed.php and
 * inc/products-page-routes.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Elementor document that backs a product route.
 *
 * Returns 0 when the page has no Elementor content yet — the caller
 * then falls back to the PHP template, so a half-migrated site keeps
 * serving the old markup instead of an empty page.
 *
 * @param string $emifree_slug Route slug. May be the product family
 *                             ('mechanical') or the language's own
 *                             slug ('mechanische-filtration').
 * @param string $emifree_lang Language, 'en' or 'de'.
 * @return int Elementor document (post) ID, or 0.
 */
function emifree_product_elementor_document_id( $emifree_slug, $emifree_lang ) {
	$emifree_doc_id = 0;

	// The family slug and the language decide the page: the German
	// sibling of `mechanical` is `mechanische-filtration`, and looking
	// the slug up on its own would render the English document on the
	// German URL.
	$emifree_page_id = emifree_find_product_page_id( $emifree_slug, $emifree_lang );
	if ( $emifree_page_id ) {
		$emifree_data = get_post_meta( $emifree_page_id, '_elementor_data', true );
		if ( ! empty( $emifree_data ) && '[]' !== trim( (string) $emifree_data ) ) {
			$emifree_doc_id = $emifree_page_id;
		}
	}

	return (int) apply_filters( 'emifree_product_elementor_document_id', $emifree_doc_id, $emifree_slug, $emifree_lang );
}

/**
 * The product route currently being served.
 *
 * @return array{slug:string,lang:string}|null Null on any other URL.
 */
function emifree_current_product_route() {
	if ( 'post' !== get_query_var( 'emifree_product' ) ) {
		return null;
	}

	$emifree_slug = (string) get_query_var( 'emifree_product_slug' );
	$emifree_lang = ( 'de' === get_query_var( 'emifree_product_lang' ) ) ? 'de' : 'en';

	if ( '' === $emifree_slug ) {
		return null;
	}

	return array(
		'slug' => $emifree_slug,
		'lang' => $emifree_lang,
	);
}

/**
 * Is the current request one of the product pages?
 *
 * Two URL shapes reach the product templates:
 *
 *   - the virtual route (/en/products/mechanical/), where the query vars
 *     emifree_product / _slug / _lang are set, and
 *   - the plain WordPress page (/products/mechanical/), where the seeded
 *     page carries a page-products-*.php template.
 *
 * @return bool
 */
function emifree_is_product_request() {
	if ( emifree_current_product_route() ) {
		return true;
	}

	if ( ! is_page() ) {
		return false;
	}

	return 0 === strpos( (string) get_page_template_slug(), 'page-products-' );
}

/**
 * Enqueue the product page's behaviour and styles.
 *
 * The behaviour script and the state stylesheet belong to the theme, not
 * to the Elementor document: the atomic style converter cannot express
 * an attribute selector, so the states the product pages need (the
 * active section pill, the active thumbnail, the revealed back-to-top
 * button) live in assets/css/product-elementor.css. See that file for
 * the full explanation.
 *
 * Loaded on both URL shapes — the virtual route and the plain page — so
 * the two render identically.
 */
function emifree_enqueue_product_page_assets() {
	if ( is_admin() || ! emifree_is_product_request() ) {
		return;
	}

	wp_enqueue_script(
		'emifree-product-page',
		get_template_directory_uri() . '/assets/js/sections/product-page.js',
		array(),
		EMIFREE_THEME_VERSION,
		true
	);

	wp_enqueue_style(
		'emifree-product-elementor',
		get_template_directory_uri() . '/assets/css/product-elementor.css',
		array(),
		EMIFREE_THEME_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_product_page_assets', 20 );

/**
 * Enqueue the Elementor styles for the product route.
 *
 * Elementor only hooks its own `Frontend::enqueue_styles()` when the
 * request is singular — see `Frontend::init()` in includes/frontend.php:
 *
 *     if ( is_singular() && $document && $document->is_built_with_elementor() ) {
 *         add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_styles' ], 20 );
 *     }
 *
 * A virtual route is never singular (`is_singular()` is false and
 * `get_the_ID()` is empty), so on `/en/products/mechanical/` the
 * document would render completely unstyled: the atomic stylesheet
 * `local-<id>-frontend-*.css` is produced by the atomic style manager,
 * and the manager is only told which document to render through the
 * `elementor/post/render` action.
 *
 * `Frontend::enqueue_styles()` is public and idempotent (it guards
 * itself with a function-static flag), so calling it here is safe even
 * if a future change makes the route singular.
 *
 * Priority 10: after Elementor registers its own stylesheets
 * (priority 5) and before the queue is read.
 */
function emifree_enqueue_product_elementor_styles() {
	$emifree_route = emifree_current_product_route();
	if ( ! $emifree_route ) {
		return;
	}

	$emifree_doc_id = emifree_product_elementor_document_id( $emifree_route['slug'], $emifree_route['lang'] );
	if ( ! $emifree_doc_id ) {
		return;
	}

	// Tell the atomic style manager which document to generate CSS for.
	do_action( 'elementor/post/render', $emifree_doc_id );

	// Mirror what Frontend::handle_page_assets() does for a singular
	// request, so a document with runtime elements or per-page assets
	// behaves the same on the route.
	$emifree_document = \Elementor\Plugin::instance()->documents->get( $emifree_doc_id );
	if ( $emifree_document ) {
		$emifree_document->update_runtime_elements();
	}

	// Elementor skipped this one because the request is not singular.
	\Elementor\Plugin::instance()->frontend->enqueue_styles();
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_product_elementor_styles', 10 );

/**
 * Render the body of a product page.
 *
 * Renders the Elementor document when the page has one, and falls
 * back to the PHP partial when it does not — so the six routes keep
 * working before, during and after the migration.
 *
 * @param string $emifree_slug Product key, e.g. 'mechanical'. Matches
 *                             the template-parts file name.
 * @param string $emifree_lang 'en' or 'de'.
 */
function emifree_render_product_body( $emifree_slug, $emifree_lang ) {
	$emifree_doc_id = emifree_product_elementor_document_id( $emifree_slug, $emifree_lang );

	if ( ! $emifree_doc_id ) {
		// Not migrated yet: the PHP template is still the source of truth.
		$emifree_partial = 'page-products-' . $emifree_slug . ( 'de' === $emifree_lang ? '-de' : '' ) . '.php';
		require_once get_template_directory() . '/template-parts/' . $emifree_partial;
		return;
	}

	// The wrapper gives the theme's product stylesheet and behaviour
	// script a scoping hook: the landing page and the product documents
	// share Elementor's `.elementor` wrapper, and the product rules must
	// not reach the landing page.
	echo '<div class="emifree-product-doc">';

	// On the bare URL (/products/mechanical/) the page IS the document.
	// the_content() runs Elementor's own content filter, which renders
	// it; get_builder_content_for_display() would refuse, because it
	// guards against rendering the post that is already being shown.
	if ( (int) get_the_ID() === $emifree_doc_id ) {
		the_content();
	} else {
		echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $emifree_doc_id, false );
	}

	echo '</div>';
}
