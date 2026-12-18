<?php
/**
 * The Elementor landing documents behind /en/ and /de/.
 *
 * The two landing pages are ordinary WordPress pages that carry an
 * Elementor document:
 *
 *   /en/  → the page registered as the English landing document
 *   /de/  → the page registered as the German landing document
 *
 * Which page is which is data, not code: the mapping lives in the
 * options emifree_landing_document_en / _de, because post IDs differ
 * between environments (a staging import, a fresh production database,
 * a duplicated site). The theme therefore never hard-codes an ID.
 *
 * The two pages are translation twins of each other (see
 * inc/translations.php), so an editor gets a "Translations" box on
 * each: the German one knows which English one it mirrors, and the
 * "copy layout" button reproduces the English layout into the German
 * document. Editing the German page never touches the English one.
 *
 * How the route serves the document
 * ---------------------------------
 * /en/ and /de/ are virtual routes (see emifree_register_homepage_lang_route()
 * in functions.php): they resolve to `index.php?emifree_homepage_lang=en|de`,
 * so the request is NOT singular. Two consequences:
 *
 *   1. Elementor never enqueues the document's stylesheet on its own —
 *      Frontend::init() only hooks enqueue_styles() when is_singular().
 *      Without the explicit call below the document renders unstyled:
 *      the atomic stylesheet is `.elementor .e-<hash> { … }`, so both the
 *      stylesheet AND the `.elementor` wrapper are mandatory.
 *
 *   2. The shim template (front-page-elementor.php) prints the header
 *      and the footer and lets Elementor print the document in between.
 *      The PHP landing page (front-page.php / front-page-de.php) stays
 *      in the repository as the fallback: when a language has no
 *      document — a half-migrated site, a fresh install that has not
 *      been seeded yet — the route serves the PHP template instead of
 *      an empty page.
 *
 * Required from functions.php after inc/translations.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The Elementor document that backs a landing-page language.
 *
 * Returns 0 when no usable document is registered for that language —
 * the caller then falls back to the PHP template.
 *
 * @param string $lang 'en' or 'de'.
 * @return int Elementor document (post) ID, or 0.
 */
function emifree_landing_document_id( $lang ) {
	$lang = in_array( $lang, array( 'en', 'de', 'es' ), true ) ? $lang : 'en';
	$id   = 0;

	$option_id = (int) get_option( 'emifree_landing_document_' . $lang, 0 );
	if ( $option_id && emifree_landing_document_is_usable( $option_id, $lang ) ) {
		$id = $option_id;
	}

	return (int) apply_filters( 'emifree_landing_elementor_document_id', $id, $lang );
}

/**
 * Can this post serve as the landing document for that language?
 *
 * The checks are deliberately strict. A half-migrated site must fall
 * back to the PHP template rather than render an empty page, and the
 * German route must never serve the English document (a mixed-language
 * homepage is worse than an unstyled one).
 *
 * @param int    $post_id Candidate post ID.
 * @param string $lang    'en' or 'de'.
 * @return bool
 */
function emifree_landing_document_is_usable( $post_id, $lang ) {
	$post = get_post( (int) $post_id );
	if ( ! $post || 'page' !== $post->post_type || 'publish' !== $post->post_status ) {
		return false;
	}

	if ( 'builder' !== get_post_meta( $post->ID, '_elementor_edit_mode', true ) ) {
		return false;
	}

	$data = get_post_meta( $post->ID, '_elementor_data', true );
	if ( empty( $data ) || '[]' === trim( (string) $data ) ) {
		return false;
	}

	// A document tagged with the other language is rejected. An untagged
	// document is accepted: the language of the ROUTE decides what the
	// visitor sees, and the editor may not have set the meta yet.
	$doc_lang = emifree_get_post_language( $post->ID );
	if ( '' !== $doc_lang && $doc_lang !== $lang ) {
		return false;
	}

	return true;
}

/**
 * The language of the landing route currently being served.
 *
 * @return string 'en', 'de', or '' when the request is not a landing route.
 */
function emifree_current_homepage_lang() {
	$lang = (string) get_query_var( 'emifree_homepage_lang' );
	if ( 'de' === $lang || 'en' === $lang || 'es' === $lang ) {
		return $lang;
	}
	return '';
}

/**
 * Enqueue the Elementor styles for the landing route.
 *
 * Elementor only hooks its own Frontend::enqueue_styles() when the
 * request is singular. The landing routes are virtual (index.php?…),
 * so the document would render completely unstyled without this call —
 * the atomic stylesheet is `.elementor .e-<hash> { … }` and is produced
 * by the atomic style manager, which is only told which document to
 * render through the `elementor/post/render` action.
 *
 * Frontend::enqueue_styles() is public and idempotent (it guards itself
 * with a function-static flag), so calling it here is safe even if a
 * future change makes the route singular.
 *
 * Priority 10: after Elementor registers its own stylesheets
 * (priority 5) and before the queue is read.
 *
 * @return void
 */
function emifree_enqueue_landing_elementor_styles() {
	if ( is_admin() ) {
		return;
	}

	$lang = emifree_current_homepage_lang();
	if ( ! $lang ) {
		return;
	}

	$doc_id = emifree_landing_document_id( $lang );
	if ( ! $doc_id ) {
		return;
	}

	// Tell the atomic style manager which document to generate CSS for.
	do_action( 'elementor/post/render', $doc_id );

	// Mirror what Frontend::handle_page_assets() does for a singular
	// request, so a document with runtime elements or per-page assets
	// behaves the same on the route.
	$document = \Elementor\Plugin::instance()->documents->get( $doc_id );
	if ( $document ) {
		$document->update_runtime_elements();
	}

	// Elementor skipped this one because the request is not singular.
	\Elementor\Plugin::instance()->frontend->enqueue_styles();

	// The states the atomic style converter cannot express — the accent
	// word in the section headings. See assets/css/landing-elementor.css.
	wp_enqueue_style(
		'emifree-landing-elementor',
		get_template_directory_uri() . '/assets/css/landing-elementor.css',
		array(),
		EMIFREE_THEME_VERSION
	);
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_landing_elementor_styles', 10 );

/**
 * Enqueue the landing document's scripts.
 *
 * The Applications section's cards are a DISCLOSURE: the classic opens the
 * description on hover, and on a phone on tap, because its card is an
 * `<article tabindex="0">`. An atomic container cannot be given a tabindex,
 * so the script gives the card the classic's focusability and toggles the
 * same custom properties the hover rule sets.
 *
 * @return void
 */
function emifree_enqueue_landing_elementor_scripts() {
	if ( is_admin() ) {
		return;
	}

	$lang = emifree_current_homepage_lang();
	if ( ! $lang ) {
		return;
	}

	wp_enqueue_script(
		'emifree-landing-applications',
		get_template_directory_uri() . '/assets/js/sections/applications.js',
		array(),
		EMIFREE_THEME_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'emifree_enqueue_landing_elementor_scripts', 10 );

/**
 * Render the body of a landing page.
 *
 * Renders the Elementor document when there is one, and reports false
 * so the caller can fall back to the PHP template.
 *
 * The document is printed through Elementor's own front-end pipeline,
 * which emits the `.elementor` wrapper the atomic stylesheet needs.
 *
 * @param string $lang 'en' or 'de'.
 * @return bool True when the document was rendered.
 */
function emifree_render_landing_body( $lang ) {
	$doc_id = emifree_landing_document_id( $lang );
	if ( ! $doc_id ) {
		return false;
	}

	echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $doc_id, false );

	return true;
}
