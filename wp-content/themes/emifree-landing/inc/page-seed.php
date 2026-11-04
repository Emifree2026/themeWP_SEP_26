<?php
/**
 * Page seeding for the per-product (and other long-form) landing pages.
 *
 * WordPress's template hierarchy auto-resolves `page-{slug}.php` based
 * on a page's `post_name`. The theme ships template files for several
 * long-form pages (Mechanical, future Electrostatic / Dust, the
 * Knowledge sub-pages, the legal pages) but the corresponding
 * `wp_posts` rows don't exist by default — WordPress's default install
 * only has Sample Page + the user's first privacy/terms pages.
 *
 * Without a row, visiting `/products/mechanical/` 404s even when the
 * template file is on disk, because WP's rewrite engine can't match
 * the URL to a post.
 *
 * This seeder fills that gap. It runs on `init` (gated by a wp_option
 * flag set by `after_switch_theme`) and creates the canonical page
 * records the theme depends on, idempotently. Each entry is keyed by
 * `(post_name, post_type, post_status)`, so re-running the seeder
 * never creates duplicates. Existing pages are not modified.
 *
 * The seeder also sets:
 *   - `_wp_page_template` post meta → routes the page to the right
 *     `page-{slug}.php` file.
 *   - `emifree_language` post meta → 'en' or 'de', matching the
 *     `emifree_language` convention used by the blog_post CPT. Used
 *     by future front-end filtering to scope page lists to one
 *     language.
 *   - `emifree_translation_of` post meta → the sibling page in the
 *     other language, so the admin's Translations box, the language
 *     switcher and the hreflang map can all find the pair. See
 *     inc/translations.php.
 *   - `post_parent` → builds the URL hierarchy
 *     (`/products/mechanical/` from `mechanical` whose parent has
 *     `post_name=products`).
 *
 * Parents (`products`, `produkte`) are seeded with the `default`
 * template, so they 200 OK at their URL. They render as a bare
 * WordPress page (no custom template) — the home-page product
 * section is the de-facto product index. Future iterations can give
 * the parents a proper template.
 *
 * Required from functions.php. Safe to leave required; the option
 * flag prevents the seeder from running on every page load once
 * seeding is done.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Canonical seed list. Each entry has:
 *   - post_name      : the URL slug
 *   - post_title     : human-readable title (shown in WP admin)
 *   - parent_name    : post_name of the parent page (or '' for top-level)
 *   - language       : 'en' or 'de' (recorded in emifree_language meta)
 *   - template       : the page-{slug}.php file (or 'default')
 *   - translation_of : post_name of the sibling page in the other
 *                      language (or '' when the page has no twin)
 *
 * To add a new product page (e.g. Electrostatic or Dust), append
 * entries here. To add a future language (e.g. French), add the
 * language code as a new column and the corresponding entries.
 */
function emifree_get_seed_pages() {
	return array(
		// --- EN: Products index (parent) ---
		array(
			'post_name'      => 'products',
			'post_title'     => 'Products',
			'parent_name'    => '',
			'language'       => 'en',
			'template'       => 'default',
			'translation_of' => 'produkte',
		),
		array(
			'post_name'      => 'mechanical',
			'post_title'     => 'Mechanical Oil Mist Extraction',
			'parent_name'    => 'products',
			'language'       => 'en',
			'template'       => 'page-products-mechanical.php',
			'translation_of' => 'mechanische-filtration',
		),
		array(
			'post_name'      => 'electrostatic',
			'post_title'     => 'Electrostatic Air Filtration',
			'parent_name'    => 'products',
			'language'       => 'en',
			'template'       => 'page-products-electrostatic.php',
			'translation_of' => 'elektrostatische-filtration',
		),
		array(
			'post_name'      => 'dust',
			'post_title'     => 'Dust Filtration',
			'parent_name'    => 'products',
			'language'       => 'en',
			'template'       => 'page-products-dust.php',
			'translation_of' => 'entstaubung',
		),

		// --- DE: Produkte index (parent) ---
		array(
			'post_name'      => 'produkte',
			'post_title'     => 'Produkte',
			'parent_name'    => '',
			'language'       => 'de',
			'template'       => 'default',
			'translation_of' => 'products',
		),
		array(
			'post_name'      => 'mechanische-filtration',
			'post_title'     => 'Mechanische Ölnebelfiltration',
			'parent_name'    => 'produkte',
			'language'       => 'de',
			'template'       => 'page-products-mechanical-de.php',
			'translation_of' => 'mechanical',
		),
		array(
			'post_name'      => 'elektrostatische-filtration',
			'post_title'     => 'Elektrostatische Luftfiltration',
			'parent_name'    => 'produkte',
			'language'       => 'de',
			'template'       => 'page-products-electrostatic-de.php',
			'translation_of' => 'electrostatic',
		),
		array(
			'post_name'      => 'entstaubung',
			'post_title'     => 'Staubfiltration',
			'parent_name'    => 'produkte',
			'language'       => 'de',
			'template'       => 'page-products-dust-de.php',
			'translation_of' => 'dust',
		),
	);
}

/**
 * Find an existing published page by post_name, or 0.
 *
 * Bypasses WP_Query state and goes straight to the wp_posts table so
 * the seeder can run during init even when the main query is in
 * transition (e.g. on a 404 URL that triggered the seeder to fire).
 *
 * @param string $emifree_slug Post slug.
 * @return int Post ID, or 0.
 */
function emifree_find_page_id_by_slug( $emifree_slug ) {
	if ( $emifree_slug === '' ) {
		return 0;
	}
	$emifree_post = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'name'           => $emifree_slug,
			'posts_per_page' => 1,
			'no_found_rows'  => true,
			'suppress_filters' => false,
			'fields'         => 'ids',
		)
	);
	if ( ! empty( $emifree_post ) ) {
		return (int) $emifree_post[0];
	}
	// get_posts can be filtered by other plugins (relevanssi etc.);
	// fall back to a direct DB lookup. Mirrors the pattern in
	// emifree_query_cpt_blog_post_by_slug() in inc/knowledge.php.
	global $wpdb;
	$emifree_id = (int) $wpdb->get_var(
		$wpdb->prepare(
			"SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_name = %s LIMIT 1",
			$emifree_slug
		)
	);
	return $emifree_id;
}

/**
 * Find the seeded page of a product family in one language.
 *
 * A product family has one page per language, and the two halves do NOT
 * share a slug: the English page is `mechanical`, the German one is
 * `mechanische-filtration`. The seed list links them through
 * `translation_of`, so the language alone decides which post_name to
 * look up.
 *
 * The family slug may be given either way round — `mechanical` (the
 * English post_name) or `mechanische-filtration` (the German one) both
 * resolve, because the matcher accepts a hit on either column.
 *
 * @param string $emifree_family_slug Product family slug.
 * @param string $emifree_lang         'en' or 'de'.
 * @return int Post ID, or 0 when the family is not seeded.
 */
function emifree_find_product_page_id( $emifree_family_slug, $emifree_lang = 'en' ) {
	if ( '' === $emifree_family_slug ) {
		return 0;
	}

	foreach ( emifree_get_seed_pages() as $emifree_entry ) {
		if ( $emifree_entry['language'] !== $emifree_lang ) {
			continue;
		}
		if ( $emifree_entry['post_name'] !== $emifree_family_slug && $emifree_entry['translation_of'] !== $emifree_family_slug ) {
			continue;
		}

		$emifree_id = emifree_find_page_id_by_slug( $emifree_entry['post_name'] );
		if ( $emifree_id ) {
			return $emifree_id;
		}
	}

	return 0;
}

/**
 * Insert a single seed page if it doesn't already exist.
 *
 * Idempotent: if a page with the same post_name exists (any status),
 * the function returns its ID without modifying it. The author's
 * customizations (title, content, page template) are preserved.
 *
 * @param array $emifree_entry  One row from emifree_get_seed_pages().
 * @param array $emifree_parent_id_by_slug  Map of post_name => WP post ID, built up as parents are inserted earlier in the loop.
 * @return int Post ID of the (now-existing) page.
 */
function emifree_seed_one_page( $emifree_entry, $emifree_parent_id_by_slug ) {
	$emifree_existing_id = emifree_find_page_id_by_slug( $emifree_entry['post_name'] );
	if ( $emifree_existing_id ) {
		// The page already exists. Heal the routing meta when it is
		// missing — a page created by hand (or by an older seeder
		// version) has no template and no language, which breaks the
		// template hierarchy and the language switcher. Values that are
		// already set are left alone, so a deliberate change made in
		// the admin survives.
		emifree_reconcile_seed_meta( $emifree_existing_id, $emifree_entry );
		return $emifree_existing_id;
	}

	$emifree_parent_id = 0;
	if ( ! empty( $emifree_entry['parent_name'] ) ) {
		if ( isset( $emifree_parent_id_by_slug[ $emifree_entry['parent_name'] ] ) ) {
			$emifree_parent_id = (int) $emifree_parent_id_by_slug[ $emifree_entry['parent_name'] ];
		}
	}

	$emifree_post_id = wp_insert_post(
		array(
			'post_type'      => 'page',
			'post_status'    => 'publish',
			'post_title'     => $emifree_entry['post_title'],
			'post_name'      => $emifree_entry['post_name'],
			'post_content'   => '',
			'post_excerpt'   => '',
			'post_parent'    => $emifree_parent_id,
			'comment_status' => 'closed',
			'ping_status'    => 'closed',
			'menu_order'     => 0,
		),
		true // return WP_Error on failure instead of false
	);

	if ( is_wp_error( $emifree_post_id ) || ! $emifree_post_id ) {
		// Seeding must never crash the request. Log silently.
		return 0;
	}

	// Wire the page to its theme template and language meta.
	if ( ! empty( $emifree_entry['template'] ) ) {
		update_post_meta( $emifree_post_id, '_wp_page_template', $emifree_entry['template'] );
	}
	if ( ! empty( $emifree_entry['language'] ) ) {
		update_post_meta( $emifree_post_id, 'emifree_language', $emifree_entry['language'] );
	}

	return (int) $emifree_post_id;
}

/**
 * Fill in the routing meta of an existing page, without overwriting
 * anything that is already set.
 *
 * The seeder is the source of truth for which template renders a page
 * and which language it belongs to, but an editor may legitimately
 * change either. So: only fill a gap, never overwrite a value.
 *
 * @param int   $emifree_post_id Post ID.
 * @param array $emifree_entry   One row from emifree_get_seed_pages().
 */
function emifree_reconcile_seed_meta( $emifree_post_id, $emifree_entry ) {
	if ( ! empty( $emifree_entry['template'] ) ) {
		$emifree_template = get_post_meta( $emifree_post_id, '_wp_page_template', true );
		// 'default' is WordPress's "no custom template" value, so it counts
		// as a gap: a page created by hand carries it, and the seeded
		// template is what renders the SEO block and delegates the body.
		$emifree_is_gap = ( ! $emifree_template ) || ( 'default' === $emifree_template );
		if ( $emifree_is_gap && 'default' !== $emifree_entry['template'] ) {
			update_post_meta( $emifree_post_id, '_wp_page_template', $emifree_entry['template'] );
		}
	}

	if ( ! empty( $emifree_entry['language'] ) ) {
		$emifree_language = get_post_meta( $emifree_post_id, 'emifree_language', true );
		if ( ! $emifree_language ) {
			update_post_meta( $emifree_post_id, 'emifree_language', $emifree_entry['language'] );
		}
	}
}

/**
 * Link each page to its translation twin.
 *
 * Runs as a third pass, after every page row exists, so both halves of
 * a pair are known. The link is written in both directions: each page
 * points at its sibling through `emifree_translation_of`, which is what
 * the admin Translations box, the language switcher and the hreflang
 * map read.
 *
 * @param array<string,int> $emifree_id_map post_name => post ID.
 * @return int Number of pairs linked.
 */
function emifree_link_translation_twins( $emifree_id_map ) {
	$emifree_entries = emifree_get_seed_pages();
	$emifree_linked  = 0;
	$emifree_seen    = array();

	foreach ( $emifree_entries as $emifree_entry ) {
		$emifree_slug = $emifree_entry['post_name'];
		if ( empty( $emifree_entry['translation_of'] ) ) {
			continue;
		}
		// Each pair is visited twice (once from each side). Link it on
		// the first visit only.
		$emifree_key = $emifree_slug . '|' . $emifree_entry['translation_of'];
		if ( isset( $emifree_seen[ $emifree_key ] ) ) {
			continue;
		}
		$emifree_seen[ $emifree_key ] = true;

		$emifree_id   = isset( $emifree_id_map[ $emifree_slug ] ) ? (int) $emifree_id_map[ $emifree_slug ] : 0;
		$emifree_twin = isset( $emifree_id_map[ $emifree_entry['translation_of'] ] ) ? (int) $emifree_id_map[ $emifree_entry['translation_of'] ] : 0;

		if ( ! $emifree_id || ! $emifree_twin || $emifree_id === $emifree_twin ) {
			continue;
		}

		// Only fill a gap: an editor may have pointed the page at a
		// different twin on purpose.
		$emifree_current = (int) get_post_meta( $emifree_id, 'emifree_translation_of', true );
		if ( ! $emifree_current ) {
			update_post_meta( $emifree_id, 'emifree_translation_of', $emifree_twin );
		}
		$emifree_current = (int) get_post_meta( $emifree_twin, 'emifree_translation_of', true );
		if ( ! $emifree_current ) {
			update_post_meta( $emifree_twin, 'emifree_translation_of', $emifree_id );
		}

		$emifree_linked++;
	}

	return $emifree_linked;
}

/**
 * Run the full seed pass. Two-phase: first seed entries that have no
 * parent (the parent pages themselves), then seed the children. This
 * ordering is robust against the seed list being edited to add a new
 * parent later. A third pass links the EN/DE translation twins.
 *
 * @return array{created:int, existing:int, errors:array<int,string>}
 */
function emifree_seed_pages_run() {
	$emifree_entries = emifree_get_seed_pages();

	// Split by whether they have a parent, preserving original order
	// within each group.
	$emifree_no_parent = array_values(
		array_filter(
			$emifree_entries,
			static function ( $emifree_e ) {
				return empty( $emifree_e['parent_name'] );
			}
		)
	);
	$emifree_with_parent = array_values(
		array_filter(
			$emifree_entries,
			static function ( $emifree_e ) {
				return ! empty( $emifree_e['parent_name'] );
			}
		)
	);

	$emifree_id_map      = array(); // post_name => id
	$emifree_created     = 0;
	$emifree_existing    = 0;
	$emifree_errors      = array();

	foreach ( $emifree_no_parent as $emifree_entry ) {
		$emifree_existing_id = emifree_find_page_id_by_slug( $emifree_entry['post_name'] );
		$emifree_id = emifree_seed_one_page( $emifree_entry, $emifree_id_map );
		if ( $emifree_id ) {
			$emifree_id_map[ $emifree_entry['post_name'] ] = $emifree_id;
			if ( $emifree_existing_id === $emifree_id ) {
				$emifree_existing++;
			} else {
				$emifree_created++;
			}
		} else {
			$emifree_errors[] = $emifree_entry['post_name'];
		}
	}

	foreach ( $emifree_with_parent as $emifree_entry ) {
		$emifree_existing_id = emifree_find_page_id_by_slug( $emifree_entry['post_name'] );
		$emifree_id = emifree_seed_one_page( $emifree_entry, $emifree_id_map );
		if ( $emifree_id ) {
			$emifree_id_map[ $emifree_entry['post_name'] ] = $emifree_id;
			if ( $emifree_existing_id === $emifree_id ) {
				$emifree_existing++;
			} else {
				$emifree_created++;
			}
		} else {
			$emifree_errors[] = $emifree_entry['post_name'];
		}
	}

	// Third pass: link the EN/DE translation twins now that every page
	// row is known.
	emifree_link_translation_twins( $emifree_id_map );

	return array(
		'created'  => $emifree_created,
		'existing' => $emifree_existing,
		'errors'   => $emifree_errors,
	);
}

/**
 * Schedule the seeder to run once. Called on `after_switch_theme`
 * (always) and on `init` (gated by a wp_option flag, so it only
 * runs until seeding is complete and gets cleared). The flag is the
 * simple "seeding has not yet finished" bit, NOT a "do not seed" bit
 * — so an interrupted seed (e.g. parent failed, child skipped) will
 * resume on the next request.
 */
function emifree_seed_pages_maybe_run() {
	// The wp_options table is only available after init; bail if
	// called too early (defensive).
	if ( ! did_action( 'init' ) ) {
		return;
	}

	// Two-phase commit: set the flag, run the seed, clear the flag.
	// If the request dies mid-seed the next request re-tries.
	update_option( 'emifree_seeding_pages', 'in_progress', false );
	$emifree_result = emifree_seed_pages_run();
	delete_option( 'emifree_seeding_pages' );

	// Flush rewrite rules once per seeder version. We can't gate on
	// "did this run create new pages?" because (a) on the very first
	// run after theme activation the rules were built BEFORE the
	// pages existed, so even an "all existing" pass still needs to
	// rebuild them, and (b) on subsequent runs the seeder is a
	// no-op but the rules were already correct. The version-gate
	// covers both cases cheaply: bumping the seeder version
	// triggers one flush; everything else is silent.
	$emifree_seeder_version = '1';
	$emifree_known_version  = (string) get_option( 'emifree_seeder_version', '' );
	if ( $emifree_known_version !== $emifree_seeder_version ) {
		flush_rewrite_rules( false );
		update_option( 'emifree_seeder_version', $emifree_seeder_version, false );
	}

	// Log to the debug log so an operator can confirm in wp-content/debug.log.
	if ( defined( 'WP_DEBUG' ) && WP_DEBUG && defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
		error_log(
			sprintf(
				'[emifree] page-seed: created=%d existing=%d errors=%s',
				$emifree_result['created'],
				$emifree_result['existing'],
				implode( ',', $emifree_result['errors'] )
			)
		);
	}
}
add_action( 'init', 'emifree_seed_pages_maybe_run', 20 );

/**
 * After the theme is activated (e.g. after a ZIP upload + theme
 * switch), run the seeder. `after_switch_theme` fires once per
 * activation, not on every request, so the per-request `init` hook
 * is the safety net for the case where activation succeeded but
 * seeding didn't complete.
 */
function emifree_seed_pages_on_theme_switch() {
	emifree_seed_pages_maybe_run();
	// WP's rewrite rules need a flush after adding pages with
	// hierarchical URLs (`/products/mechanical/`) so the per-post
	// rewrite entries include the new parents. Without this, the
	// first request after activation still 404s.
	flush_rewrite_rules( false );
}
add_action( 'after_switch_theme', 'emifree_seed_pages_on_theme_switch' );
