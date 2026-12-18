<?php
/**
 * Hero section, Piece 4 (extract from front-page.php into a template part).
 *
 * Full markup mirrors the live state of src/components/Hero.jsx from the
 * React landing page (commit e0b55f3e):
 *  - Single landing video (no dual-video carousel, no inline style.opacity fight)
 *  - CSS-only fade-in entrance via hero-fade-in / hero-fade-up keyframes
 *  - 6-client-logo strip anchored to the bottom, grayscale until hover
 *
 * Composed by front-page.php with get_template_part( 'template-parts/section', 'hero' ).
 *
 * Strings come from inc/hero.php (English) or inc/hero_de.php (German).
 * The i18n loader picks the right one based on the emifree_lang cookie.
 */

require_once get_template_directory() . '/inc/i18n.php';
emifree_require_section_data( 'hero' );
$emifree_hero = emifree_hero_data();
?>

<section id="hero" class="relative w-full min-h-[100dvh] flex flex-col overflow-hidden bg-[#0a0a0a]">

	<?php /* ----- Critical inline CSS for the hero (LCP-friendly) -----
	   The h1 headline is the intended LCP element. WindPress + main.css
	   paint the Tailwind utility classes (text-4xl/text-5xl/text-6xl,
	   font-bold, leading-tight, etc.) at runtime, which means until
	   that injection completes the h1 renders at the browser's default
	   sizing — small enough that a smaller element (like the secondary
	   CTA link) becomes the LCP candidate instead.

	   This inline block forces the h1 to its visually-correct size
	   from the first paint, regardless of what utility-CSS runtime is
	   or isn't loaded. `!important` overrides any Tailwind utility that
	   arrives later, so the h1 stays the same size after WindPress
	   injects (no layout-shift-from-utility-injection later). The block
	   only emits on hero pages (this template part is only included
	   from front-page*.php), so the FCP cost is ~280 bytes of inline
	   CSS on those routes. */ ?>
	<style>
		#hero > div > h1 {
			font-size: clamp(2.25rem, 6vw, 3.75rem) !important;
			line-height: 1.15 !important;
			font-weight: 700 !important;
			color: #fff !important;
			letter-spacing: -0.02em !important;
			margin: 0 0 1.5rem 0 !important;
			opacity: 1 !important;
		}
	</style>

	<!-- Background videos, two-up carousel.
	     Two videos play alternately: when the active one ends, JS
	     cross-fades to the other and lets it play through; on its end,
	     back to the first. Both <video> elements sit at the same
	     z-index (z-0), the carousel is driven by opacity, not stacking
	     order. The dark gradient overlay sits at z-20 so the
	     foreground copy always reads on the same scrim regardless of
	     which video is visible; foreground content sits at z-30.

	     Why no poster? The previous stack used poster="emilogo.png"
	     which made the static logo flash for a moment while each video
	     downloaded/decoded. With two videos alternating, that flash
	     would happen on every swap. Dropping the poster attribute
	     means the browser keeps the last decoded frame visible until
	     the next one is ready (no flashing still image).

	     Why no `loop` on the markup? The carousel swaps on the
	     `ended` event, so each video plays once and then hands off.
	     The carousel logic in assets/js/main.js owns the loop.

	     Why `opacity-0` by default? Both videos must render into the
	     same compositing layer so the cross-fade is smooth. main.js
	     adds `emifree-hero-video--active` to whichever video should
	     be visible at any moment; CSS transitions handle the fade. -->
	<div class="absolute inset-0 w-full h-full bg-[#0a0a0a]">
		<video
			id="hero-video-primary"
			muted
			playsinline
			webkit-playsinline
			preload="metadata"
			class="emifree-hero-video absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-1000 z-0"
		>
			<source src="<?php echo esc_url( get_template_directory_uri() . '/assets/videos/Video Project hero.mp4' ); ?>" type="video/mp4">
		</video>
		<video
			id="hero-video-secondary"
			muted
			playsinline
			webkit-playsinline
			preload="none"
			class="emifree-hero-video absolute inset-0 w-full h-full object-cover opacity-0 transition-opacity duration-1000 z-0"
		>
			<source src="<?php echo esc_url( get_template_directory_uri() . '/assets/videos/Landing Video_2.1.mp4' ); ?>" type="video/mp4">
		</video>
		<!-- Dark gradient overlay. Light enough that the video keeps
		     its visual presence; dark enough that the headline and chips
		     stay readable on bright frames. Top edge eases down to 35%
		     black; middle band (where the headline + chips live) sits at
		     50%; bottom (logos) goes a bit darker for legibility. -->
		<div class="absolute inset-0 z-20 bg-gradient-to-b from-black/55 via-black/50 to-black/70"></div>
		<div class="absolute inset-0 z-20 bg-gradient-to-br from-emerald-500/5 to-transparent"></div>

		<?php /* AI disclosure badge (EU AI Act Art. 50).
		       Both hero videos are AI-generated; the registry in
		       inc/ai-disclosure.php decides that, so swapping in a
		       filmed hero drops the badge without touching this
		       template. Its z-index (25) puts it above the gradient
		       scrim (z-20) but below the foreground content (z-30). */ ?>
		<?php
		echo emifree_ai_disclosure_badge( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, badge markup is built from escaped parts.
			get_template_directory_uri() . '/assets/videos/Video Project hero.mp4',
			array( 'modifier' => 'hero' )
		);
		?>
	</div>

	<!-- Main content. pt-16 (64px) clears the fixed header at the top
	     on every viewport — the header bar is h-16, so this matches.
	     Without it the flexbox-centered h1 ends up half-hidden behind
	     the header at mobile widths (375px) where vertical room is
	     tightest. -->
	<div class="relative z-30 flex flex-col items-center justify-center flex-1 px-5 pt-16 md:pt-20 text-center" style="padding-bottom: clamp(120px, 22vh, 180px);">
		<h1 class="text-4xl sm:text-5xl md:text-6xl font-bold text-white leading-tight tracking-tight mb-6 hero-fade-up">
			<?php echo esc_html( $emifree_hero['headline'] ); ?>
		</h1>

		<?php /* Value strip, three short keyword chips. Each chip is a
		   rounded-pill with a small blue SVG icon prefix + label. The
		   data array provides {label, icon} pairs; the icon "kind" maps
		   to inline SVG below so the data layer stays free of raw
		   markup. Chips are <li>s inside a <ul> for screen readers, and
		   the ul carries an aria-label that joins the labels so AT
		   reads it as a single list ("Self-cleaning, Energy Saving,
		   HEPA filter") instead of three separated spans.

		   Vertical rhythm: tight gap to the headline (mb-6 on h1), then
		   chips live close to the headline as a "what you get" subtitle.
		   Larger gap (mb-10) before the secondary link so the eye reads
		   (H1 → chips → quiet link → primary CTA) as four distinct
		   phases.

		   Chip styling, contrast pass after the first iteration read as
		   too subtle on bright video frames. Background is now a real
		   tinted navy with backdrop-blur (the frosted look from the
		   reference screenshot) instead of a 4% white wash, and the
		   label/icon sit at full white / full blue for guaranteed
		   readability. */ ?>
		<?php
		$emifree_chip_icons = array(
			'cycle'     => '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 1 1-3.5-7.1"/><path d="M21 4v6h-6"/></svg>',
			'energy'    => '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>',
			'hepa'      => '<svg class="w-3.5 h-3.5 sm:w-4 sm:h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-12V5l-8-3-8 3v5c0 8 8 12 8 12z"/><path d="M9 12l2 2 4-4"/></svg>',
		);
		?>
		<ul
			class="flex flex-wrap items-center justify-center gap-3 sm:gap-4 mb-10 hero-fade-up"
			style="animation-delay: 150ms;"
			aria-label="<?php echo esc_attr( implode( ', ', array_column( $emifree_hero['value_strip'], 'label' ) ) ); ?>"
		>
			<?php foreach ( $emifree_hero['value_strip'] as $emifree_chip ) :
				$emifree_chip_icon = isset( $emifree_chip_icons[ $emifree_chip['icon'] ] ) ? $emifree_chip_icons[ $emifree_chip['icon'] ] : '';
				// Two of the three chips now navigate:
				//   - 'cycle' (Self-cleaning)        → #technology
				//     in-page anchor, so the user can read about the
				//     auto-cleaning mechanism.
				//   - 'hepa'  (HEPA filter)          → /en/knowledge/
				//     hepa-filters-cnc-industrial-workshops/ — the new
				//     HEPA article landing. Cross-page link, so the
				//     browser does a full navigation (not the in-page
				//     smooth-scroll that the 'cycle' chip gets).
				// 'energy' (Energy Saving) stays as a decorative <span>.
				// Detection is by icon kind (translation-independent)
				// rather than by label text. The href + aria-label
				// suffix vary per link target so screen readers and
				// users know where the chip will go.
				$emifree_chip_href          = '';
				$emifree_chip_aria_suffix   = '';
				$emifree_chip_data_link_key = '';
				if ( 'cycle' === $emifree_chip['icon'] ) {
					$emifree_chip_href          = '#technology';
					$emifree_chip_aria_suffix   = __( 'see the technology behind it', 'emifree-landing' );
					$emifree_chip_data_link_key = 'cycle';
				} elseif ( 'hepa' === $emifree_chip['icon'] ) {
					$emifree_chip_href          = home_url( '/en/knowledge/hepa-filters-cnc-industrial-workshops/' );
					$emifree_chip_aria_suffix   = __( 'learn about HEPA filters in CNC workshops', 'emifree-landing' );
					$emifree_chip_data_link_key = 'hepa';
				}
				$emifree_chip_is_link = ( '' !== $emifree_chip_href );
				$emifree_chip_tag     = $emifree_chip_is_link ? 'a' : 'span';
				$emifree_chip_attrs   = $emifree_chip_is_link
					? ' href="' . esc_url( $emifree_chip_href ) . '" data-emifree-chip-link="' . esc_attr( $emifree_chip_data_link_key ) . '" aria-label="' . esc_attr( $emifree_chip['label'] ) . ' — ' . esc_attr( $emifree_chip_aria_suffix ) . '"'
					: '';
				$emifree_chip_classes = 'inline-flex items-center gap-2 rounded-full border border-white/25 bg-white/10 backdrop-blur-sm px-4 py-2 text-sm sm:text-base font-medium text-white whitespace-nowrap transition-all duration-200'
					. ( $emifree_chip_is_link
						? ' hover:bg-white/20 hover:border-white/45 focus-visible:bg-white/20 focus-visible:border-white/45 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/70 focus-visible:ring-offset-2 focus-visible:ring-offset-black/30 cursor-pointer no-underline'
						: '' );
				?>
				<li>
					<<?php echo $emifree_chip_tag; ?><?php echo $emifree_chip_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, attrs built from allowlisted icon kind, escaped values. ?> class="<?php echo esc_attr( $emifree_chip_classes ); ?>">
						<?php if ( '' !== $emifree_chip_icon ) : ?>
							<span class="text-blue-300 flex items-center justify-center"><?php echo $emifree_chip_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, closed allowlist above, no user input. ?></span>
						<?php endif; ?>
						<?php echo esc_html( $emifree_chip['label'] ); ?>
					</<?php echo $emifree_chip_tag; ?>>
				</li>
			<?php endforeach; ?>
		</ul>

		<?php /* Secondary CTA, a quiet underlined text link, NOT a button.
		   Sits below the keywords and ABOVE the primary button so the
		   primary remains the visual peak (last + most-button-shaped in
		   the stack). White text + soft underline keep it intentionally
		   subordinate; the arrow is part of the label so it's read as
		   one phrase by assistive tech. Routes to #technology. The
		   smooth-scroll handler in header.js picks up href="#technology"
		   without any extra wiring.

		   text-shadow lifts the small underlined text off bright frames
		   (white machining flashes) where a plain white link would lose
		   its underline. mb-8 below gives a clear gap before the
		   primary button so the two CTAs read as separate intentions. */ ?>
		<a
			href="#technology"
			class="text-white underline underline-offset-4 decoration-white/70 hover:decoration-white hover:text-white text-sm sm:text-base font-medium transition-colors duration-200 hero-fade-up mb-8"
			style="animation-delay: 300ms; text-shadow: 0 1px 2px rgba(0,0,0,0.5), 0 2px 6px rgba(0,0,0,0.4);"
		>
			<?php echo esc_html( $emifree_hero['secondary_link_label'] ); ?>
		</a>

		<?php /* Primary CTA, single dominant button at the bottom of the
		   stack. Anchors to #contact (existing contact section). Uses an
		   <a> styled as a button so the browser's native smooth-scroll
		   (wired in assets/js/sections/header.js for all in-page anchors)
		   does the right thing without any per-button JS. NO arrow icon —
		   the user asked for a single, dominant CTA, so visual weight
		   should land on the label, not on a directional glyph. */ ?>
		<a
			href="#contact"
			class="bg-gradient-to-r from-blue-700 to-cyan-500 text-white px-10 py-5 rounded-full font-semibold text-xl flex items-center justify-center transition-all duration-300 shadow-lg hover:shadow-xl hero-fade-up"
			style="animation-delay: 450ms; background-image: linear-gradient(90deg, #1d4ed8 0%, #06b6d4 100%); background-color: #2563eb;"
		>
			<?php echo esc_html( $emifree_hero['primary_cta_label'] ); ?>
		</a>
	</div>

	<!-- Client logos strip -->
	<div class="absolute left-0 right-0 z-20 w-full" style="bottom: clamp(24px, 5vh, 48px);">
		<div class="max-w-5xl mx-auto px-4">
			<p class="text-white/60 text-[10px] sm:text-xs uppercase tracking-wider mb-2 text-center">
				<?php echo esc_html( $emifree_hero['logos_label'] ); ?>
			</p>
			<div class="flex flex-wrap items-center justify-center gap-x-4 gap-y-3 sm:flex-nowrap sm:gap-6 md:gap-8 lg:gap-12">
				<?php foreach ( $emifree_hero['logos'] as $emifree_logo ) : ?>
					<div class="flex items-center justify-center w-[30%] sm:w-auto h-6 sm:h-8 md:h-10 grayscale opacity-50 hover:grayscale-0 hover:opacity-100 transition-all duration-300">
						<?php /* width/height attrs + aspect-ratio style give the
						   browser a reserved box for the lazy-loaded SVG, so
						   the swap-in doesn't shift the row. The actual rendered
						   size is still clamped by max-width inline. */ ?>
						<img
							src="<?php echo esc_url( get_template_directory_uri() . '/assets/logo_clients/' . $emifree_logo['file'] ); ?>"
							alt="<?php echo esc_attr( $emifree_logo['name'] ); ?>"
							class="h-full w-auto object-contain brightness-0 invert"
							style="max-width: <?php echo esc_attr( $emifree_logo['max'] ); ?>; aspect-ratio: 200 / 80;"
							loading="lazy"
							decoding="async"
							width="200"
							height="80"
						>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	</div>

</section>