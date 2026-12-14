<?php
/**
 * Front page, served from the Elementor landing document.
 *
 * The landing page exists twice — once per language — as a WordPress
 * page that carries an Elementor document:
 *
 *   /en/  → the English landing document
 *   /de/  → the German landing document
 *
 * This template is the shim between the virtual route (see
 * emifree_register_homepage_lang_route() in functions.php) and that
 * document. It keeps the three things the document does not own:
 *
 *   - the SEO surface (description, OG/Twitter cards, canonical,
 *     hreflang alternates, the Organization / WebSite / Product JSON-LD
 *     set) — see inc/seo-front-page.php, which is per-language;
 *   - the theme's header and footer;
 *   - the <main> landmark.
 *
 * The document itself is printed by Elementor's own front-end pipeline,
 * which emits the `.elementor` wrapper the atomic stylesheet needs.
 *
 * The PHP landing page (front-page.php / front-page-de.php) is the
 * fallback: when the language has no Elementor document, the route
 * serves that template instead. That keeps a half-migrated site
 * serving real content rather than an empty page.
 */

$emifree_lang = emifree_current_homepage_lang();
$emifree_lang = $emifree_lang ? $emifree_lang : 'en';
$emifree_de   = ( 'de' === $emifree_lang );

// Landing-page SEO surface, meta description, OG/Twitter cards,
// canonical, hreflang alternates (en ↔ de + x-default), and the
// Organization / WebSite / Product JSON-LD set. Without this the
// homepage ships no description and the validator flags it as
// having no schema.org elements detected. Must run BEFORE
// get_header() so the wp_head callbacks are registered before the
// <head> is emitted.
require_once get_template_directory() . '/inc/seo-front-page.php';
emifree_seo_front_page( $emifree_lang );

get_header();
?>

<main>
	<?php
	// The dispatcher only sends this template here when the language
	// has a document, but the guard keeps the page honest if the
	// option is removed between the two calls.
	if ( ! emifree_render_landing_body( $emifree_lang ) ) {
		// No document: fall back to the PHP landing page, section by
		// section, exactly as front-page.php / front-page-de.php do.
		$emifree_sections = array( 'hero', 'products', 'applications', 'technology', 'knowledge', 'contact' );

		foreach ( $emifree_sections as $emifree_section ) {
			$emifree_part = $emifree_section . ( $emifree_de ? '-de' : '' );
			if ( locate_template( 'template-parts/section-' . $emifree_part . '.php' ) ) {
				get_template_part( 'template-parts/section', $emifree_part );
			}
		}

		if ( locate_template( 'template-parts/inquiry-modal.php' ) ) {
			get_template_part( 'template-parts/inquiry-modal' );
		}
	}
	?>
</main>

<?php
get_footer();
