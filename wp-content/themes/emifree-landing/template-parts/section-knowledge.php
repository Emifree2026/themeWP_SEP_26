<?php
/**
 * Knowledge section, 3 tabs (Industry Insights / About Us / Downloads).
 *
 * Mirrors src/components/Knowledge.jsx from the React app post-cleanup
 * (no FAQ, no Latest Articles grid).
 *
 *  - Industry Insights: 2 FeaturedBlogCards (rendered via the shared
 *    emifree_featured_blog_card() helper in inc/blog-cards.php) + a
 *    "View All Articles" link to /blog/.
 *  - About Us: "Our Story" 2-column grid + stats, "Our Mission" 4 value
 *    cards, and a "Trusted by Industry Leaders" client-name strip.
 *  - Downloads: 4 catalog cards linking to /assets/catalog/<file>.pdf.
 *    Only 2 PDFs exist on disk in this commit (ECO AIR EN, ECO AIR DE);
 *    the EARIA EN + Full Range 2026 slots render as "coming soon"
 *    placeholders to preserve React parity. Plus a "Need Custom
 *    Documentation?" CTA banner linking to /#contact.
 *
 * Tab switching is handled by assets/js/sections/knowledge.js,
 * enqueued in functions.php when this section template is loaded.
 *
 * Card links (/blog/{slug}/) and the Contact CTA (/#contact) 404 in this
 * commit, known-limited, fixed in Pieces 15 + 16 + 9 respectively.
 */

require_once get_template_directory() . '/inc/i18n.php';
emifree_require_section_data( 'knowledge' );
emifree_require_section_data( 'blog-cards' );
emifree_enqueue_section_script( 'knowledge' );

$emifree_knowledge_icons   = emifree_knowledge_icons();
$emifree_blog_posts        = emifree_blog_posts();
$emifree_catalog_pdfs      = emifree_catalog_pdfs();

// Tab config: key => [label, icon-key, href]. Drives the tab list;
// the panel IDs follow the same key (data-emifree-tab="blog" pairs
// with data-emifree-panel="blog"). Each `href` is the crawlable
// sub-page URL, used by the <a> tab elements below so the tabs
// are real links (not just JS-driven buttons). Knowledge.js
// intercepts the click to keep the in-page tab UX; with JS off the
// href is followed normally.
$emifree_knowledge_tabs = array(
	'blog'      => array(
		'label' => 'Industry Insights',
		'icon'  => 'book-open',
		'href'  => home_url( '/en/knowledge/insights/' ),
	),
	'about'     => array(
		'label' => 'About Us',
		'icon'  => 'users',
		'href'  => home_url( '/en/knowledge/about/' ),
	),
	'downloads' => array(
		'label' => 'Downloads',
		'icon'  => 'download',
		'href'  => home_url( '/en/knowledge/downloads/' ),
	),
);
?>

<section id="knowledge" class="py-12 md:py-24 bg-white scroll-mt-20">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<?php /* ----- Section header ----- */ ?>
		<div class="text-center mb-16">
			<h2 class="text-4xl md:text-5xl font-bold text-zinc-900 mb-6">
				Resources &amp; <span class="text-blue-700">Knowledge</span>
			</h2>
			<p class="text-xl text-slate-600 max-w-3xl mx-auto">
				Explore our latest insights, company updates, and technical resources to stay informed about industrial air filtration.
			</p>
			<div class="mt-8">
				<a
					href="<?php echo esc_url( home_url( '/en/knowledge/tools/' ) ); ?>"
					class="inline-flex items-center gap-2 text-white px-8 py-4 rounded-full font-semibold text-lg hover:shadow-xl transition-all duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
					style="background: linear-gradient(90deg, #1d4ed8 0%, #06b6d4 100%); box-shadow: 0 10px 25px rgba(6, 182, 212, 0.25);"
				>
					Open Our Free Engineering Tools
					<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14"></path>
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m12 5 7 7-7 7"></path>
					</svg>
				</a>
			</div>
		</div>

		<?php /* ----- Tab list (3 tabs) ----- Real <a href> elements, not
		   <button>. Each tab now points at its own crawlable sub-page
		   (e.g. /en/knowledge/insights/) so Googlebot, screen readers,
		   and no-JS visitors get a real link. assets/js/sections/knowledge.js
		   intercepts the click when JS is available so the in-page
		   tab-switching UX still works on the hub itself; with JS off
		   the link navigates to the sub-page. The "Free Engineering
		   Tools" CTA below is the same idea but as a primary button. */ ?>
		<div class="flex flex-wrap justify-center gap-4 mb-12" role="tablist" aria-label="Knowledge center sections">
			<?php $emifree_ktab_first = true; foreach ( $emifree_knowledge_tabs as $emifree_ktab_key => $emifree_ktab ) :
				$emifree_ktab_href = isset( $emifree_ktab['href'] ) ? $emifree_ktab['href'] : home_url( '/en/knowledge/' . $emifree_ktab_key . '/' );
				?>
				<a
					href="<?php echo esc_url( $emifree_ktab_href ); ?>"
					role="tab"
					id="emifree-tab-<?php echo esc_attr( $emifree_ktab_key ); ?>"
					aria-selected="<?php echo $emifree_ktab_first ? 'true' : 'false'; ?>"
					aria-controls="emifree-panel-<?php echo esc_attr( $emifree_ktab_key ); ?>"
					data-emifree-tab="<?php echo esc_attr( $emifree_ktab_key ); ?>"
					class="emifree-knowledge-tab px-8 py-4 rounded-full font-semibold transition-all duration-300 flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 <?php echo $emifree_ktab_first ? 'bg-blue-700 text-white shadow-lg' : 'bg-white text-slate-600 hover:bg-slate-100 hover:text-blue-700 border border-slate-200'; ?>"
				>
					<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
						<?php echo $emifree_knowledge_icons[ $emifree_ktab['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
					</svg>
					<?php echo esc_html( $emifree_ktab['label'] ); ?>
				</a>
			<?php $emifree_ktab_first = false; endforeach; ?>
		</div>

		<?php /* ----- Panel A: Industry Insights (default visible) ----- */ ?>
		<div
			role="tabpanel"
			id="emifree-panel-blog"
			aria-labelledby="emifree-tab-blog"
			data-emifree-panel="blog"
			class="emifree-knowledge-panel"
		>
			<h3 class="text-2xl md:text-3xl font-bold text-zinc-900 flex items-center gap-3 mb-8">
				<svg class="w-7 h-7 text-amber-500" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
					<?php echo $emifree_knowledge_icons['award']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
				</svg>
				Featured Articles
			</h3>

			<?php
			// Show only the 2 most-recent EN posts in the Featured Articles
			// panel on the landing page. The merged feed pulls from both
			// the legacy emifree_blog_posts() PHP-array AND any published
			// blog_post CPT entries tagged emifree_language=en, sorted
			// DESC by date so newly-published CPT posts surface here
			// automatically (no template edit needed). Older posts remain
			// reachable from the blog index (/blog/) and the per-tool
			// cross-links.
			$emifree_featured_posts = emifree_get_all_blog_posts_merged( 'en', $emifree_blog_posts );
			$emifree_featured_posts = array_slice( $emifree_featured_posts, 0, 2, true );

			// HEPA editorial guide, rendered as a full-width featured
			// card ABOVE the 2-col blog-post grid. It's not a blog_post
			// (CPT) and not in the legacy emifree_blog_posts() array —
			// it's a Knowledge subsection (/en/knowledge/hepa-filters-cnc-
			// industrial-workshops/) — so the emifree_featured_blog_card()
			// helper doesn't apply (that helper hardcodes /blog/{slug}/).
			// Inlining here keeps the HEPA URL correct AND lets the card
			// use a different visual treatment (red "Safety Guide" pill
			// matching the red safety note on the article page itself)
			// to signal it's editorial content, not a blog post.
			$emifree_hepa_card = array(
				'url'         => home_url( '/en/knowledge/hepa-filters-cnc-industrial-workshops/' ),
				'hero_src'    => get_template_directory_uri() . '/assets/products/hepa/hepa-1.webp',
				'hero_alt'    => 'HEPA filter close-up',
				'title'       => 'HEPA Filters in CNC &amp; Industrial Workshops: Uses, Limits &amp; Safety',
				'category'    => 'Safety Guide',
				'category_tone' => 'red',  // red bg instead of the default amber used on blog cards
				'date'        => 'October 14, 2026',
				'read_time'   => '6 min read',
				'excerpt'     => 'How HEPA filters control fine dust in CNC and industrial workshops — what they capture, what they don’t (gases, vapors, oil mist), and the combustible-dust safety rules you need to follow before installing one.',
			);
			?>

			<?php /* HEPA featured card, full-width above the 2-col grid.
			   2-col on `lg` and a horizontal card body (image left, text
			   right) on `lg+`; on mobile it stacks vertically. The card
			   is a direct link to the HEPA Knowledge subsection (not
			   /blog/{slug}/, so emifree_featured_blog_card() can't be
			   reused here). */ ?>
			<a
				href="<?php echo esc_url( $emifree_hepa_card['url'] ); ?>"
				class="group block bg-white rounded-3xl overflow-hidden shadow-lg hover:shadow-xl transition-all duration-300 mb-8 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
				aria-label="<?php echo esc_attr( 'Read article: ' . wp_strip_all_tags( $emifree_hepa_card['title'] ) ); ?>"
			>
				<div class="grid grid-cols-1 lg:grid-cols-5">
					<div class="lg:col-span-2 aspect-video lg:aspect-auto bg-gradient-to-br from-slate-100 to-blue-50 relative overflow-hidden">
						<img
							src="<?php echo esc_url( $emifree_hepa_card['hero_src'] ); ?>"
							alt="<?php echo esc_attr( $emifree_hepa_card['hero_alt'] ); ?>"
							class="absolute inset-0 w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
							loading="lazy"
							decoding="async"
							width="1280"
							height="720"
						>
						<span class="absolute top-4 left-4 bg-red-600 text-white px-3 py-1 rounded-full text-sm font-semibold">
							<?php echo esc_html( $emifree_hepa_card['category'] ); ?>
						</span>
					</div>
					<div class="lg:col-span-3 p-6 lg:p-8 flex flex-col justify-center">
						<div class="flex items-center gap-4 text-sm text-slate-500 mb-3">
							<span class="inline-flex items-center gap-1">
								<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
									<?php echo $emifree_knowledge_icons['calendar']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
								</svg>
								<?php echo esc_html( $emifree_hepa_card['date'] ); ?>
							</span>
							<span class="inline-flex items-center gap-1">
								<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
									<?php echo $emifree_knowledge_icons['clock']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
								</svg>
								<?php echo esc_html( $emifree_hepa_card['read_time'] ); ?>
							</span>
						</div>
						<h3 class="text-2xl lg:text-3xl font-bold text-zinc-900 mb-3 group-hover:text-blue-700 transition-colors">
							<?php echo wp_kses_post( $emifree_hepa_card['title'] ); ?>
						</h3>
						<p class="text-slate-600 mb-4 text-base lg:text-lg">
							<?php echo esc_html( $emifree_hepa_card['excerpt'] ); ?>
						</p>
						<span class="inline-flex items-center gap-1 text-blue-700 font-medium">
							Read article
							<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
								<?php echo $emifree_knowledge_icons['chevron-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
							</svg>
						</span>
					</div>
				</div>
			</a>

			<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
				<?php foreach ( $emifree_featured_posts as $emifree_post ) : ?>
					<?php emifree_featured_blog_card( $emifree_post ); ?>
				<?php endforeach; ?>
			</div>

			<div class="text-center">
				<a
					href="<?php echo esc_url( home_url( '/blog/' ) ); ?>"
					class="inline-flex items-center gap-2 bg-white border-2 border-blue-700 text-blue-700 px-8 py-3 rounded-full font-semibold hover:bg-blue-700 hover:text-white transition-all duration-300 focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
				>
					View All Articles
					<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
						<?php echo $emifree_knowledge_icons['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
					</svg>
				</a>
			</div>
		</div>

		<?php /* ----- Panel B: About Us ----- */ ?>
		<div
			role="tabpanel"
			id="emifree-panel-about"
			aria-labelledby="emifree-tab-about"
			data-emifree-panel="about"
			class="hidden emifree-knowledge-panel"
		>
			<?php /* Our Story, 2-column grid */ ?>
			<div class="grid grid-cols-1 lg:grid-cols-2 gap-12 mb-16 items-center">
				<div>
					<h3 class="text-2xl md:text-3xl font-bold text-zinc-900 flex items-center gap-3 mb-6">
						<svg class="w-7 h-7 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
							<?php echo $emifree_knowledge_icons['book-marked']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
						</svg>
						Our Story
					</h3>
					<p class="text-lg text-slate-600 mb-6 leading-relaxed">
						Founded in Berlin in 2010, Emifree GmbH emerged from a vision to create filtration solutions that balance industrial performance with environmental responsibility. What started as a small engineering team focused on CNC machining applications has grown into a global leader in air filtration technology.
					</p>

					<div class="grid grid-cols-3 gap-6">
						<?php
						$emifree_stats = array(
							array( 'value' => '2010', 'label' => 'Founded' ),
							array( 'value' => '500+', 'label' => 'Clients Worldwide' ),
							array( 'value' => '15+',  'label' => 'Countries' ),
						);
						foreach ( $emifree_stats as $emifree_stat ) :
							?>
							<div class="text-center">
								<div class="text-3xl font-bold text-blue-700 mb-1"><?php echo esc_html( $emifree_stat['value'] ); ?></div>
								<div class="text-sm text-slate-600"><?php echo esc_html( $emifree_stat['label'] ); ?></div>
							</div>
						<?php endforeach; ?>
					</div>
				</div>

				<div class="bg-gradient-to-br from-blue-100 to-cyan-50 rounded-3xl p-8 flex flex-col items-center justify-center aspect-video">
					<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/icons/berlin.png' ); ?>" alt="Based in Berlin" class="w-20 h-20 object-contain">
					<p class="text-lg font-semibold text-zinc-900 mt-4">Based in Berlin, Germany</p>
					<p class="text-sm text-slate-600">Serving industry worldwide since 2010</p>
				</div>
			</div>

			<?php /* Our Mission, 4 value cards */ ?>
			<div class="mb-16 text-center">
				<h3 class="text-2xl md:text-3xl font-bold text-zinc-900 mb-4">Our Mission</h3>
				<p class="text-lg text-slate-600 max-w-3xl mx-auto mb-12">
					We believe that clean air is a fundamental right in every workplace. Our mission is to develop innovative filtration technologies that protect workers, reduce environmental impact, and help industries operate more sustainably.
				</p>

				<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 text-left">
					<?php
					$emifree_values = array(
						array(
							'icon'  => 'leaf',
							'title' => 'Sustainability',
							'desc'  => 'Designing products that minimize environmental footprint',
						),
						array(
							'icon'  => 'shield',
							'title' => 'Safety First',
							'desc'  => 'Protecting worker health with proven filtration efficiency',
						),
						array(
							'icon'  => 'settings',
							'title' => 'Innovation',
							'desc'  => 'Continuously improving our technology and processes',
						),
						array(
							'icon'  => 'target',
							'title' => 'Reliability',
							'desc'  => 'Delivering consistent performance our customers can trust',
						),
					);
					foreach ( $emifree_values as $emifree_value ) :
						?>
						<div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 hover:shadow-lg transition-all duration-300">
							<div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center mb-4">
								<svg class="w-6 h-6 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
									<?php echo $emifree_knowledge_icons[ $emifree_value['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
								</svg>
							</div>
							<h4 class="font-semibold text-zinc-900 mb-2"><?php echo esc_html( $emifree_value['title'] ); ?></h4>
							<p class="text-sm text-slate-600"><?php echo esc_html( $emifree_value['desc'] ); ?></p>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

			<?php /* Trusted by Industry Leaders, clients strip */ ?>
			<div class="bg-slate-100 rounded-3xl p-8 text-center">
				<h3 class="text-2xl md:text-3xl font-bold text-zinc-900 mb-6">Trusted by Industry Leaders</h3>
				<div class="flex flex-wrap justify-center gap-x-8 gap-y-3 items-center">
					<?php
					$emifree_clients = array(
						'Mercedes-Benz',
						'BMW',
						'General Motors',
						'NSK Bearings',
						'Knorr-Bremse',
						'Siemens',
						'Bosch',
						'ThyssenKrupp',
					);
					foreach ( $emifree_clients as $emifree_client_name ) :
						?>
						<span class="text-lg font-semibold text-slate-500 hover:text-slate-800 transition-colors duration-200">
							<?php echo esc_html( $emifree_client_name ); ?>
						</span>
					<?php endforeach; ?>
				</div>
			</div>
		</div>

		<?php /* ----- Panel C: Downloads ----- */ ?>
		<div
			role="tabpanel"
			id="emifree-panel-downloads"
			aria-labelledby="emifree-tab-downloads"
			data-emifree-panel="downloads"
			class="hidden emifree-knowledge-panel"
		>
			<h3 class="text-2xl md:text-3xl font-bold text-zinc-900 flex items-center gap-3 mb-8">
				<svg class="w-7 h-7 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
					<?php echo $emifree_knowledge_icons['book-open']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
				</svg>
				Product Brochures
			</h3>

			<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
				<?php foreach ( $emifree_catalog_pdfs as $emifree_pdf ) : ?>
					<?php emifree_knowledge_pdf_card( $emifree_pdf, $emifree_knowledge_icons ); ?>
				<?php endforeach; ?>
			</div>

				<div class="rounded-3xl p-8 md:p-12 text-white text-center" style="background: linear-gradient(90deg, #1d4ed8 0%, #06b6d4 100%);">
				<h3 class="text-2xl md:text-3xl font-bold mb-4">Need Custom Documentation?</h3>
				<p class="text-lg text-blue-100 mb-8 max-w-2xl mx-auto">
					Can't find what you're looking for? Contact our technical team for custom datasheets, CAD drawings, or specific documentation for your application.
				</p>
				<a
					href="/#contact"
					class="inline-flex items-center gap-2 bg-white text-blue-700 px-8 py-4 rounded-full font-semibold hover:bg-blue-50 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
				>
					Contact Technical Support
					<svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
						<?php echo $emifree_knowledge_icons['arrow-right']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
					</svg>
				</a>
			</div>
		</div>

	</div>
</section>
