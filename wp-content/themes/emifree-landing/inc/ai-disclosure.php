<?php
/**
 * AI content disclosure — EU AI Act Art. 50.
 *
 * Art. 50 of Regulation (EU) 2024/1689 has applied since 2 August 2026
 * (the AI Act's general application date). It splits the transparency
 * duty between two actors:
 *
 *   - Art. 50(2): the PROVIDER of a generative system (Midjourney,
 *     Runway, Adobe, ...) must mark the output in a machine-readable,
 *     detectable form. That duty is the vendor's, not ours.
 *   - Art. 50(4): the DEPLOYER — us, when we publish the result on our
 *     own site — must disclose that the content is artificially
 *     generated or manipulated. For content that is evidently artistic
 *     or creative, the disclosure must be made "in an appropriate
 *     manner that does not hamper the display or enjoyment" of it,
 *     which is exactly what a small badge sitting on the media is.
 *   - Art. 50(1): only bites if we ship a conversational AI to
 *     visitors. We don't, so it doesn't apply today.
 *
 * How this module is wired:
 *
 *   1. emifree_ai_disclosure_registry() is the single source of truth
 *      for "which assets on this site are AI-generated". It is one flat
 *      array in one place. Adding a newly AI-generated asset is a
 *      one-line change; no template has to be touched.
 *   2. The media is asked whether it is AI-generated
 *      (emifree_ai_disclosure_lookup) and, when it is, the badge is
 *      printed (emifree_ai_disclosure_badge). An asset that is NOT in
 *      the registry renders without a badge, so replacing an AI render
 *      with a real photograph removes the label by itself — the badge
 *      can never drift out of sync with reality.
 *   3. Every badge carries data-emifree-ai="true" plus a kind, and
 *      every page that carries AI media also emits a machine-readable
 *      <meta> marker, so the disclosure is detectable both by a human
 *      reading the page and by a crawler reading the source.
 *
 * The label text is language-aware (EN / DE / ES) through
 * emifree_get_lang(); this theme is a hard template fork with no
 * gettext, so the string cannot come from a translation table.
 *
 * ── What is different in this line ──────────────────────────────────────
 *
 * The classic prints the badge from its own template parts, because the
 * classic's hero video is a <video> element inside a PHP template. Here
 * the hero video is an Elementor `e-background-video` widget, so there
 * is no template to print from: the badge is injected into the rendered
 * document by emifree_ai_disclosure_elementor_content() instead.
 *
 * The registry differs too, and it has to: the classic keeps its videos
 * as THEME assets (`assets/videos/…`), while this line's hero video
 * lives in the Media Library (`wp-content/uploads/…`). The classic's
 * blog entry matches on the `wp-content/uploads/*` wildcard, and that
 * wildcard cannot be ported here: every attachment in this site's Media
 * Library sits under wp-content/uploads/, including the product
 * photographs, which are real photographs. A wildcard would badge a real
 * product photo, which is the one failure mode worth avoiding.
 *
 * Note on scope: Art. 50(4)'s disclosure duty is triggered by deep
 * fakes (realistic depictions of real people, objects or events) and by
 * AI-written text published on matters of public interest. Product
 * renders of our own filtration equipment are not deep fakes, so a
 * strict reading does not require a per-image label on them. We label
 * them anyway — it is cheap now that the mechanism exists, it removes
 * any argument about whether a given image is synthetic, and it is the
 * kind of transparency a B2B buyer in the EU appreciates.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'emifree_ai_disclosure_registry' ) ) :
	/**
	 * The AI-generated assets on this site.
	 *
	 * Shape:
	 *   <surface key> => array(
	 *       'kind'   => 'image' | 'video',
	 *       'source' => free-text note about the provenance (optional),
	 *       'assets' => list of URL fragments that identify the asset,
	 *                 matched as a plain substring of the media URL.
	 *                 A trailing '*' turns the entry into a prefix
	 *                 match (used for the blog image directories, whose
	 *                 file names come from the post data at runtime).
	 *   )
	 *
	 * The fragment is matched against the URL as it appears in the
	 * markup, before esc_url() percent-encodes it — so 'Video Project
	 * hero.mp4' matches with a literal space, not '%20'.
	 *
	 * 'source' is surfaced as data-emifree-ai-source on the badge. Fill
	 * it in with the generator that produced the asset ("Midjourney",
	 * "Runway", ...) — it is the provenance trail we would point at if
	 * anyone asks where a given picture came from.
	 *
	 * @return array<string, array{kind:string, source:string, assets:string[]}>
	 */
	function emifree_ai_disclosure_registry() {
		return array(
			// The hero background videos.
			//
			// Two copies of the hero video live in this line: the theme's
			// own assets (used by the PHP landing page, which is the
			// fallback when a language has no Elementor document) and the
			// Media Library attachment the Elementor landing document
			// points at. Both are the same AI-generated film, so both
			// are registered.
			//
			// The Media Library copy is matched by FILE NAME, never by
			// its directory: matching 'wp-content/uploads/' would badge
			// every attachment in the library — including the product
			// photographs, which are real photographs.
			'hero-video' => array(
				'kind'   => 'video',
				'source' => '',
				'assets' => array(
					'assets/videos/Video Project hero.mp4',
					'assets/videos/Landing Video_2.1.mp4',
					'Video-Project-hero.mp4',
				),
			),
		);
	}
endif;

if ( ! function_exists( 'emifree_ai_disclosure_lookup' ) ) :
	/**
	 * Look a media URL up in the registry.
	 *
	 * @param string $url Media URL as the template built it.
	 * @return array{surface:string, kind:string, source:string}|null
	 *         Null when the asset is not registered as AI-generated.
	 */
	function emifree_ai_disclosure_lookup( $url ) {
		$url = (string) $url;
		if ( '' === $url ) {
			return null;
		}

		foreach ( emifree_ai_disclosure_registry() as $emifree_key => $emifree_entry ) {
			foreach ( $emifree_entry['assets'] as $emifree_fragment ) {
				$emifree_is_prefix = ( '*' === substr( $emifree_fragment, -1 ) );
				$emifree_needle    = $emifree_is_prefix ? substr( $emifree_fragment, 0, -1 ) : $emifree_fragment;

				if ( '' === $emifree_needle ) {
					continue;
				}
				if ( false !== strpos( $url, $emifree_needle ) ) {
					return array(
						'surface' => $emifree_key,
						'kind'    => $emifree_entry['kind'],
						'source'  => isset( $emifree_entry['source'] ) ? $emifree_entry['source'] : '',
					);
				}
			}
		}

		return null;
	}
endif;

if ( ! function_exists( 'emifree_ai_disclosure_label' ) ) :
	/**
	 * The visible label, in the visitor's language.
	 *
	 * "KI-generiert" is the standard German term for AI-generated; the
	 * CSS uppercases both strings, so they render as "AI-GENERATED" and
	 * "KI-GENERIERT".
	 *
	 * @return string
	 */
	function emifree_ai_disclosure_label() {
		$emifree_lang = function_exists( 'emifree_get_lang' ) ? emifree_get_lang() : 'en';
		if ( 'de' === $emifree_lang ) {
			return 'KI-generiert';
		}
		if ( 'es' === $emifree_lang ) {
			return 'Generado con IA';
		}
		return 'AI-generated';
	}
endif;

if ( ! function_exists( 'emifree_ai_disclosure_badge' ) ) :
	/**
	 * Render the disclosure badge for a media URL.
	 *
	 * Returns an empty string when the asset is not registered as
	 * AI-generated, so a caller can call this unconditionally.
	 *
	 * The URL may also be an array, for a group of media that share one
	 * box. The first URL that the registry recognises wins, so the badge
	 * appears as soon as ANY of the group is AI-generated: an AI image
	 * shown without a label is the failure mode worth avoiding, not a
	 * label on a frame that happens to be a real photo.
	 *
	 * The badge is absolutely positioned by assets/css/ai-disclosure.css
	 * and carries pointer-events: none, so it never swallows a click on
	 * the media underneath.
	 *
	 * @param string|string[] $url  Media URL, or list of media URLs.
	 * @param array            $args {
	 *     @type string|string[] $modifier Optional CSS modifier suffix(es),
	 *                           e.g. 'hero' renders emifree-ai-badge--hero,
	 *                           'topright' renders emifree-ai-badge--topright.
	 * }
	 * @return string Badge markup, or '' when the asset is not AI-generated.
	 */
	function emifree_ai_disclosure_badge( $url, $args = array() ) {
		$emifree_match = null;
		foreach ( (array) $url as $emifree_candidate ) {
			$emifree_match = emifree_ai_disclosure_lookup( $emifree_candidate );
			if ( $emifree_match ) {
				break;
			}
		}

		if ( ! $emifree_match ) {
			return '';
		}

		$emifree_label   = emifree_ai_disclosure_label();
		$emifree_classes = 'emifree-ai-badge';
		foreach ( (array) ( isset( $args['modifier'] ) ? $args['modifier'] : array() ) as $emifree_modifier ) {
			$emifree_classes .= ' emifree-ai-badge--' . sanitize_html_class( $emifree_modifier );
		}

		// The brain glyph is the lucide "brain" icon (24x24, stroke
		// based), the same icon family the Technology section already
		// uses for its check / arrow glyphs. It is decorative: the
		// label text next to it carries the meaning, and the SVG is
		// aria-hidden so screen readers don't read the path data.
		ob_start();
		?>
		<span
			class="<?php echo esc_attr( $emifree_classes ); ?>"
			data-emifree-ai="true"
			data-emifree-ai-kind="<?php echo esc_attr( $emifree_match['kind'] ); ?>"
			<?php if ( '' !== $emifree_match['source'] ) : ?>
				data-emifree-ai-source="<?php echo esc_attr( $emifree_match['source'] ); ?>"
			<?php endif; ?>
			title="<?php echo esc_attr( $emifree_label ); ?>"
		>
			<svg class="emifree-ai-badge__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
				<path d="M12 5a3 3 0 1 0-5.997.125 4 4 0 0 0-2.526 5.77 4 4 0 0 0 .556 6.588A4 4 0 1 0 12 18Z"></path>
				<path d="M12 5a3 3 0 1 1 5.997.125 4 4 0 0 1 2.526 5.77 4 4 0 0 1-.556 6.588A4 4 0 1 1 12 18Z"></path>
				<path d="M15 13a4.5 4.5 0 0 1-3-4 4.5 4.5 0 0 1-3 4"></path>
				<path d="M17.599 6.5a3 3 0 0 0 .399-1.375"></path>
				<path d="M6.003 5.125A3 3 0 0 0 6.401 6.5"></path>
				<path d="M3.477 10.896a4 4 0 0 1 .585-.396"></path>
				<path d="M19.938 10.5a4 4 0 0 1 .585.396"></path>
				<path d="M6 18a4 4 0 0 1-1.967-.516"></path>
				<path d="M19.967 17.484A4 4 0 1 1 18 18"></path>
			</svg>
			<span class="emifree-ai-badge__text"><?php echo esc_html( $emifree_label ); ?></span>
		</span>
		<?php
		return (string) ob_get_clean();
	}
endif;

if ( ! function_exists( 'emifree_ai_disclosure_elementor_content' ) ) :
	/**
	 * Put the badge on an Elementor document's AI-generated media.
	 *
	 * The classic prints the badge from its own template parts. Here the
	 * media is an Elementor widget, so the badge has to be placed into
	 * the rendered document.
	 *
	 * WHERE it goes, and why it matters:
	 *
	 * The badge is `position: absolute`, so its offset parent must be a
	 * positioned element, and its z-index only counts inside the
	 * stacking context it is painted in. The hero's video widget is
	 * painted at z-index 0 and the hero's scrim at z-index 20, so a
	 * badge placed INSIDE the video widget would be trapped under the
	 * scrim's dark gradient. The badge therefore goes into the element
	 * that CONTAINS the video widget — the hero root, which is
	 * position: relative — where z-index 25 puts it above the scrim and
	 * below the hero's foreground content, exactly as in the classic.
	 *
	 * HOW the container is found: Elementor prints every element with a
	 * `data-e-type` attribute, so the element that opens immediately
	 * before the video widget's own opening tag is the video's
	 * container. The badge is inserted right after that opening tag.
	 *
	 * @param string $content The rendered document.
	 * @return string The document, with the badge where it belongs.
	 */
	function emifree_ai_disclosure_elementor_content( $content ) {
		if ( ! is_string( $content ) || false === strpos( $content, 'data-e-type="e-background-video"' ) ) {
			return $content;
		}

		$emifree_widget_at = strpos( $content, 'data-e-type="e-background-video"' );
		if ( false === $emifree_widget_at ) {
			return $content;
		}

		// The media URL, out of the <source> inside the widget.
		if ( ! preg_match( '#<source[^>]+src="([^"]+)"#i', substr( $content, $emifree_widget_at ), $emifree_source ) ) {
			return $content;
		}

		$emifree_badge = emifree_ai_disclosure_badge(
			$emifree_source[1],
			array( 'modifier' => 'hero' )
		);
		if ( '' === $emifree_badge ) {
			return $content;
		}

		// The opening tag of the element that contains the video widget:
		// the last element opening tag before it.
		$emifree_head = substr( $content, 0, $emifree_widget_at );
		if ( ! preg_match_all( '#<div\b[^>]*\bdata-e-type="[^"]+"[^>]*>#', $emifree_head, $emifree_tags, PREG_OFFSET_CAPTURE ) ) {
			return $content;
		}
		$emifree_last = end( $emifree_tags[0] );
		if ( ! $emifree_last ) {
			return $content;
		}
		$emifree_at = $emifree_last[1] + strlen( $emifree_last[0] );

		return substr( $content, 0, $emifree_at ) . $emifree_badge . substr( $content, $emifree_at );
	}
endif;
add_filter( 'elementor/frontend/the_content', 'emifree_ai_disclosure_elementor_content' );

if ( ! function_exists( 'emifree_ai_disclosure_ai_templates' ) ) :
	/**
	 * Templates that render AI-generated media.
	 *
	 * Drives the page-level machine-readable marker. The list is
	 * explicit rather than sniffed, so a template that gains AI media
	 * later shows up in review as a one-line change here.
	 *
	 * @return string[]
	 */
	function emifree_ai_disclosure_ai_templates() {
		return array(
			'front-page.php',              // The PHP landing page.
			'front-page-de.php',
			'front-page-elementor.php',   // The Elementor landing document.
		);
	}
endif;

if ( ! function_exists( 'emifree_ai_disclosure_note_template' ) ) :
	/**
	 * Remember which template finally renders the request.
	 *
	 * WordPress applies the `template_include` filter inside
	 * template-loader.php, before the template file is included and
	 * therefore before wp_head() runs — so by the time wp_head fires
	 * we already know the page we are about to render. Priority 9999
	 * makes this run last, after the theme's own template_include
	 * filters (the homepage dispatcher swaps front-page.php for
	 * front-page-de.php there), so the template we record is the one
	 * that actually renders.
	 *
	 * @param string $template Absolute path of the chosen template.
	 * @return string
	 */
	function emifree_ai_disclosure_note_template( $template ) {
		$GLOBALS['emifree_ai_disclosure_template'] = basename( $template );
		return $template;
	}
endif;
add_filter( 'template_include', 'emifree_ai_disclosure_note_template', 9999 );

if ( ! function_exists( 'emifree_ai_disclosure_head' ) ) :
	/**
	 * Emit the machine-readable marker for pages carrying AI media.
	 *
	 * Art. 50(2)'s machine-readable duty sits with the provider of the
	 * generative system, but a deployer that publishes synthetic media
	 * should still make the fact machine-detectable on its own pages.
	 * Two meta tags do that without a new schema.org vocabulary:
	 *
	 *   <meta name="ai-generated-content" content="true">
	 *
	 * plus the human-readable label so a tool that only reads strings
	 * still gets something useful. The per-element marker on each badge
	 * (data-emifree-ai="true") carries the same signal with finer
	 * granularity.
	 */
	function emifree_ai_disclosure_head() {
		$emifree_template = isset( $GLOBALS['emifree_ai_disclosure_template'] ) ? (string) $GLOBALS['emifree_ai_disclosure_template'] : '';

		if ( '' === $emifree_template || ! in_array( $emifree_template, emifree_ai_disclosure_ai_templates(), true ) ) {
			return;
		}

		echo '<meta name="ai-generated-content" content="true">' . "\n";
		echo '<meta name="ai-generated-content:label" content="' . esc_attr( emifree_ai_disclosure_label() ) . '">' . "\n";
	}
endif;
add_action( 'wp_head', 'emifree_ai_disclosure_head', 5 );
