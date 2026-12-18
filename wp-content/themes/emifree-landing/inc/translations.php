<?php
/**
 * Translation twins: one page per language, linked to each other.
 *
 * Why this file exists
 * --------------------
 * The site is bilingual (EN + DE) and every long-form page exists
 * twice: once per language, as two separate WordPress pages. The site
 * deliberately does NOT use WPML, Polylang or any other multilingual
 * plugin:
 *
 *   - Both WPML and Polylang put "a separate post per language" behind
 *     a paid tier. The free tiers translate interface strings only,
 *     which this theme does not need (it hard-codes EN/DE copy).
 *   - The theme already owns the language plumbing. `emifree_language`
 *     and `emifree_translation_of` post meta already exist and are
 *     already editable in the admin for the blog_post CPT (see
 *     inc/cpt-blog.php), and inc/seo.php already emits
 *     `<link rel="alternate" hreflang="…">` plus the automatic
 *     x-default. A multilingual plugin would emit a second, competing
 *     set of hreflang tags, which search engines treat as a conflict.
 *   - The theme routes the prefixed URLs (`/en/…`, `/de/…`) itself
 *     through rewrite rules (inc/products-page-routes.php,
 *     inc/knowledge.php, inc/nav.php). A plugin's own URL handling
 *     would fight those rules.
 *
 * So the one thing a plugin would have bought us — "one document per
 * language, linked in the admin, with one click to copy the layout" —
 * is implemented here, in the theme, at no cost.
 *
 * What an editor gets
 * --------------------
 * Every page's edit screen carries a "Translations" box:
 *   - which language the page is,
 *   - which page it is the translation of,
 *   - links to that sibling (edit / view),
 *   - a button that copies the sibling's Elementor layout into this
 *     page, so a new language version starts from the finished
 *     original instead of from an empty canvas.
 *
 * Editing the German page never touches the English one. They are two
 * separate WordPress pages holding two separate Elementor documents;
 * the link between them is metadata, not a shared template.
 *
 * Required from functions.php.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/* -------------------------------------------------------------------------
 * 1. Meta registration
 *
 * The blog_post CPT registers the same two keys for its own subtype in
 * inc/cpt-blog.php. Registering them for `page` keeps the two
 * implementations consistent: same key names, same sanitisation, same
 * values ('en' / 'de').
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'emifree_register_translation_meta' ) ) :
	function emifree_register_translation_meta() {
		register_meta(
			'page',
			'emifree_language',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => '',
				'show_in_rest'      => false,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => function ( $value ) {
					$value = strtolower( (string) $value );
					return in_array( $value, array( 'en', 'de' ), true ) ? $value : '';
				},
			)
		);

		register_meta(
			'page',
			'emifree_translation_of',
			array(
				'type'              => 'integer',
				'single'            => true,
				'default'           => 0,
				'show_in_rest'      => false,
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
				'sanitize_callback' => function ( $value ) {
					$value = (int) $value;
					return $value > 0 ? $value : 0;
				},
			)
		);
	}
endif;
add_action( 'init', 'emifree_register_translation_meta' );

/* -------------------------------------------------------------------------
 * 2. Read helpers
 * ------------------------------------------------------------------------- */

/**
 * The language of a post: 'en', 'de' or '' when unset.
 *
 * @param int $post_id Post ID.
 * @return string
 */
function emifree_get_post_language( $post_id ) {
	$emifree_lang = strtolower( (string) get_post_meta( (int) $post_id, 'emifree_language', true ) );
	return in_array( $emifree_lang, array( 'en', 'de', 'es' ), true ) ? $emifree_lang : '';
}

/**
 * The post this one is a translation of, or 0.
 *
 * @param int $post_id Post ID.
 * @return int
 */
function emifree_get_translation_of( $post_id ) {
	$emifree_post_id = (int) $post_id;
	$emifree_twin_id = (int) get_post_meta( $emifree_post_id, 'emifree_translation_of', true );

	if ( $emifree_twin_id <= 0 || $emifree_twin_id === $emifree_post_id ) {
		return 0;
	}

	$emifree_twin = get_post( $emifree_twin_id );
	if ( ! $emifree_twin || 'trash' === $emifree_twin->post_status ) {
		return 0;
	}

	return $emifree_twin_id;
}

/**
 * Every page that carries a language, as post_id => "EN — Title".
 *
 * Used to populate the "this page is the translation of" dropdown.
 *
 * @param int $exclude_id Post ID to leave out (the page being edited).
 * @return array<int,string>
 */
function emifree_get_language_page_choices( $exclude_id = 0 ) {
	$emifree_ids = get_posts(
		array(
			'post_type'      => 'page',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'exclude'        => $exclude_id ? array( (int) $exclude_id ) : array(),
			'meta_query'     => array(
				array(
					'key'     => 'emifree_language',
					'compare' => 'EXISTS',
				),
			),
		)
	);

	$emifree_choices = array();
	foreach ( $emifree_ids as $emifree_id ) {
		$emifree_lang = emifree_get_post_language( $emifree_id );
		if ( ! $emifree_lang ) {
			continue;
		}
		$emifree_label              = ( 'de' === $emifree_lang ? 'DE' : 'EN' ) . ' — ' . get_the_title( $emifree_id );
		$emifree_choices[ (int) $emifree_id ] = $emifree_label;
	}

	return $emifree_choices;
}

/* -------------------------------------------------------------------------
 * 3. Elementor document copy
 * ------------------------------------------------------------------------- */

/**
 * Clear Elementor's cached render for a document.
 *
 * Elementor\Document::save() is the same code path the editor's
 * "Update" button takes: it regenerates the per-post CSS file and
 * drops the 24-hour `_elementor_element_cache` row. Called with no data
 * it leaves the document tree untouched — it only invalidates.
 *
 * Nothing here deletes cache meta directly; the invalidation goes
 * through Elementor's own API so the CSS and the cache stay consistent
 * with each other.
 *
 * @param int $post_id Post ID.
 * @return bool True when the cache was invalidated.
 */
function emifree_flush_elementor_document_cache( $post_id ) {
	if ( ! did_action( 'elementor/loaded' ) || ! class_exists( '\Elementor\Plugin' ) ) {
		return false;
	}

	$emifree_document = \Elementor\Plugin::instance()->documents->get( (int) $post_id, false );
	if ( ! $emifree_document ) {
		return false;
	}

	return (bool) $emifree_document->save( array() );
}

/**
 * Copy an Elementor document from one page onto another.
 *
 * Copies the four meta keys that make up an Elementor document:
 * `_elementor_data` (the atomic tree, with its styles travelling
 * inside it), `_elementor_edit_mode`, `_elementor_template_type` and
 * `_elementor_page_settings`. The target's own title, slug, parent and
 * language are untouched — only the layout moves.
 *
 * @param int $from_id Source post ID.
 * @param int $to_id   Target post ID.
 * @return true|WP_Error
 */
function emifree_copy_elementor_document( $from_id, $to_id ) {
	$emifree_from = (int) $from_id;
	$emifree_to   = (int) $to_id;

	if ( $emifree_from <= 0 || $emifree_to <= 0 || $emifree_from === $emifree_to ) {
		return new WP_Error(
			'emifree_copy_invalid_ids',
			__( 'Pick two different pages.', 'emifree-theme' )
		);
	}

	if ( ! current_user_can( 'edit_post', $emifree_from ) || ! current_user_can( 'edit_post', $emifree_to ) ) {
		return new WP_Error(
			'emifree_copy_forbidden',
			__( 'You are not allowed to edit one of those pages.', 'emifree-theme' )
		);
	}

	$emifree_data = get_post_meta( $emifree_from, '_elementor_data', true );
	if ( ! $emifree_data ) {
		return new WP_Error(
			'emifree_copy_no_source',
			__( 'The source page has no Elementor layout to copy.', 'emifree-theme' )
		);
	}

	// update_post_meta() unslashes on the way in, so the value has to be
	// slashed first — the same thing Elementor does in save_elements().
	update_post_meta( $emifree_to, '_elementor_data', wp_slash( $emifree_data ) );
	update_post_meta( $emifree_to, '_elementor_edit_mode', 'builder' );

	$emifree_template_type = get_post_meta( $emifree_from, '_elementor_template_type', true );
	if ( $emifree_template_type ) {
		update_post_meta( $emifree_to, '_elementor_template_type', $emifree_template_type );
	}

	$emifree_settings = get_post_meta( $emifree_from, '_elementor_page_settings', true );
	if ( $emifree_settings ) {
		update_post_meta( $emifree_to, '_elementor_page_settings', wp_slash( $emifree_settings ) );
	}

	if ( ! emifree_flush_elementor_document_cache( $emifree_to ) ) {
		return new WP_Error(
			'emifree_copy_cache',
			__( 'The layout was copied but Elementor\'s cache could not be cleared. Reload the page to see it.', 'emifree-theme' )
		);
	}

	return true;
}

/* -------------------------------------------------------------------------
 * 4. Admin metabox
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'emifree_translations_meta_box_cb' ) ) :
	function emifree_translations_meta_box_cb( $post ) {
		$emifree_post_id  = (int) $post->ID;
		$emifree_language = emifree_get_post_language( $emifree_post_id );
		$emifree_twin_id  = emifree_get_translation_of( $emifree_post_id );
		$emifree_choices  = emifree_get_language_page_choices( $emifree_post_id );
		$emifree_has_own = (bool) get_post_meta( $emifree_post_id, '_elementor_data', true );
		$emifree_twin_has = $emifree_twin_id ? (bool) get_post_meta( $emifree_twin_id, '_elementor_data', true ) : false;

		wp_nonce_field( 'emifree_translations_meta_box', 'emifree_translations_nonce' );
		?>
		<p>
			<label for="emifree_language"><strong><?php esc_html_e( 'Language', 'emifree-theme' ); ?></strong></label><br>
			<select id="emifree_language" name="emifree_language" class="widefat">
				<option value="" <?php selected( $emifree_language, '' ); ?>><?php esc_html_e( '— unset —', 'emifree-theme' ); ?></option>
				<option value="en" <?php selected( $emifree_language, 'en' ); ?>><?php esc_html_e( 'English', 'emifree-theme' ); ?></option>
				<option value="de" <?php selected( $emifree_language, 'de' ); ?>><?php esc_html_e( 'German', 'emifree-theme' ); ?></option>
			</select>
		</p>
		<p>
			<label for="emifree_translation_of"><strong><?php esc_html_e( 'Translation of', 'emifree-theme' ); ?></strong></label><br>
			<select id="emifree_translation_of" name="emifree_translation_of" class="widefat">
				<option value="0" <?php selected( $emifree_twin_id, 0 ); ?>><?php esc_html_e( '— not a translation —', 'emifree-theme' ); ?></option>
				<?php foreach ( $emifree_choices as $emifree_choice_id => $emifree_choice_label ) : ?>
					<option value="<?php echo esc_attr( $emifree_choice_id ); ?>" <?php selected( $emifree_twin_id, $emifree_choice_id ); ?>>
						<?php echo esc_html( $emifree_choice_label ); ?>
					</option>
				<?php endforeach; ?>
			</select>
			<span class="description"><?php esc_html_e( 'The page in the other language that this one mirrors. Linking them keeps the language switcher and the hreflang tags pointing at the right URLs.', 'emifree-theme' ); ?></span>
		</p>
		<?php if ( $emifree_twin_id ) : ?>
			<p>
				<strong><?php esc_html_e( 'Sibling page', 'emifree-theme' ); ?></strong><br>
				<?php echo esc_html( get_the_title( $emifree_twin_id ) ); ?>
				(<?php echo esc_html( get_post_meta( $emifree_twin_id, 'emifree_language', true ) ); ?>)
				<br>
				<a href="<?php echo esc_url( (string) get_edit_post_link( $emifree_twin_id ) ); ?>"><?php esc_html_e( 'Edit sibling', 'emifree-theme' ); ?></a>
				&middot;
				<a href="<?php echo esc_url( (string) get_permalink( $emifree_twin_id ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View sibling', 'emifree-theme' ); ?></a>
			</p>
		<?php endif; ?>

		<?php if ( $emifree_twin_id && $emifree_twin_has ) : ?>
			<p>
				<strong><?php esc_html_e( 'Elementor layout', 'emifree-theme' ); ?></strong>
				<?php if ( $emifree_has_own ) : ?>
					<span class="description"><?php esc_html_e( 'This page has its own layout. Copying replaces it.', 'emifree-theme' ); ?></span>
				<?php else : ?>
					<span class="description"><?php esc_html_e( 'This page has no layout yet.', 'emifree-theme' ); ?></span>
				<?php endif; ?>
			</p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="emifree_copy_elementor_document">
				<input type="hidden" name="from" value="<?php echo esc_attr( $emifree_twin_id ); ?>">
				<input type="hidden" name="to" value="<?php echo esc_attr( $emifree_post_id ); ?>">
				<?php wp_nonce_field( 'emifree_copy_elementor_document' ); ?>
				<button type="submit" class="button button-secondary">
					<?php esc_html_e( 'Copy the sibling\'s layout into this page', 'emifree-theme' ); ?>
				</button>
			</form>
		<?php endif; ?>
		<?php
	}
endif;

if ( ! function_exists( 'emifree_register_translations_meta_box' ) ) :
	function emifree_register_translations_meta_box() {
		add_meta_box(
			'emifree_translations',
			__( 'Translations', 'emifree-theme' ),
			'emifree_translations_meta_box_cb',
			'page',
			'side',
			'default'
		);
	}
endif;
add_action( 'add_meta_boxes_page', 'emifree_register_translations_meta_box' );

/* -------------------------------------------------------------------------
 * 5. Save the language + twin pointer
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'emifree_save_translations_meta_box' ) ) :
	function emifree_save_translations_meta_box( $post_id, $post ) {
		if ( ! isset( $_POST['emifree_translations_nonce'] ) ) {
			return;
		}
		$emifree_nonce = sanitize_text_field( wp_unslash( $_POST['emifree_translations_nonce'] ) );
		if ( ! wp_verify_nonce( $emifree_nonce, 'emifree_translations_meta_box' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! $post || 'page' !== $post->post_type ) {
			return;
		}

		$emifree_post_id  = (int) $post_id;
		$emifree_language = isset( $_POST['emifree_language'] ) ? sanitize_text_field( wp_unslash( $_POST['emifree_language'] ) ) : '';
		if ( ! in_array( $emifree_language, array( 'en', 'de' ), true ) ) {
			$emifree_language = '';
		}
		update_post_meta( $emifree_post_id, 'emifree_language', $emifree_language );

		$emifree_twin_id = isset( $_POST['emifree_translation_of'] ) ? absint( $_POST['emifree_translation_of'] ) : 0;
		if ( $emifree_twin_id === $emifree_post_id || ( $emifree_twin_id && ! get_post( $emifree_twin_id ) ) ) {
			$emifree_twin_id = 0;
		}
		update_post_meta( $emifree_post_id, 'emifree_translation_of', $emifree_twin_id );

		// Keep the link symmetric, so both pages can find each other
		// without a reverse database lookup.
		if ( $emifree_twin_id ) {
			$emifree_other = (int) get_post_meta( $emifree_twin_id, 'emifree_translation_of', true );
			if ( $emifree_other !== $emifree_post_id ) {
				update_post_meta( $emifree_twin_id, 'emifree_translation_of', $emifree_post_id );
			}
		}
	}
endif;
add_action( 'save_post_page', 'emifree_save_translations_meta_box', 10, 2 );

/* -------------------------------------------------------------------------
 * 6. admin-post handler for the layout copy
 * ------------------------------------------------------------------------- */

if ( ! function_exists( 'emifree_handle_copy_elementor_document' ) ) :
	function emifree_handle_copy_elementor_document() {
		$emifree_from  = isset( $_POST['from'] ) ? absint( $_POST['from'] ) : 0;
		$emifree_to    = isset( $_POST['to'] ) ? absint( $_POST['to'] ) : 0;
		$emifree_nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';

		if ( ! $emifree_nonce || ! wp_verify_nonce( $emifree_nonce, 'emifree_copy_elementor_document' ) ) {
			wp_die(
				esc_html__( 'That link has expired. Go back and try again.', 'emifree-theme' ),
				'',
				array( 'response' => 403 )
			);
		}

		$emifree_result = emifree_copy_elementor_document( $emifree_from, $emifree_to );
		if ( is_wp_error( $emifree_result ) ) {
			wp_die(
				esc_html( $emifree_result->get_error_message() ),
				'',
				array( 'response' => 400 )
			);
		}

		$emifree_back = $emifree_to ? get_edit_post_link( $emifree_to, 'raw' ) : admin_url();
		wp_safe_redirect( add_query_arg( 'emifree_translations', 'copied', $emifree_back ) );
		exit;
	}
endif;
add_action( 'admin_post_emifree_copy_elementor_document', 'emifree_handle_copy_elementor_document' );
