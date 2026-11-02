<?php
/**
 * Contact section, 4-field contact form (left) + 3 contact-info
 * cards (right). Mirrors src/components/Contact.jsx from the React
 * app post-cleanup (no KPI strip, "Direction" not "Visit Us").
 *
 * The form's submit is wired via assets/js/sections/contact.js to
 * admin-ajax.php with action=send_contact. The AJAX handler lives in
 * functions.php (emifree_handle_contact_submit).
 *
 * Per the user's decision, the section heading keeps the React's
 * gradient text on "cleaner air?" (explicit override of the no-AI-tells
 * rule for this section). The "Direction" card renders plain text with
 * no link (per user direction).
 *
 * The Inquiry CTAs in Products (data-emifree-inquiry) and Technology
 * (data-emifree-inquiry="technology") fall back to smooth-scroll to
 * #contact when the future Inquiry modal (Piece 10) hasn't shipped.
 */

require_once get_template_directory() . '/inc/i18n.php';
emifree_require_section_data( 'contact' );
emifree_enqueue_contact_script();

$emifree_contact_icons = emifree_contact_icons();
$emifree_contact_info   = emifree_contact_info();
?>

<section id="contact" class="py-12 md:py-24 bg-slate-50 md:bg-gradient-to-br md:from-slate-50 md:via-white md:to-blue-50 scroll-mt-20">
	<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

		<?php /* ----- Section header ----- */ ?>
		<div class="text-center mb-20">
			<h2 class="text-4xl md:text-5xl font-bold text-zinc-900 mb-6">
				Ready for <span class="text-blue-700">cleaner air?</span>
			</h2>
			<p class="text-xl text-zinc-600 max-w-3xl mx-auto">
				Plan your next filtration project with us and schedule a free consultation with our engineering team.
			</p>
		</div>

		<div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-start">

			<?php /* ----- Left column: contact form ----- */ ?>
			<div class="bg-white rounded-3xl p-8 shadow-xl">
				<h3 class="text-2xl font-bold text-zinc-900 mb-6">Send us a message</h3>

<?php
// The form markup lives in a shared partial so the classic homepage
// and the [emifree_contact_form] shortcode (Elementor) can never drift.
$emifree_contact_form_lang = 'en';
$emifree_contact_form_partial = file_exists( get_stylesheet_directory() . '/template-parts/partials/contact-form.php' )
	? get_stylesheet_directory() . '/template-parts/partials/contact-form.php'
	: get_template_directory() . '/template-parts/partials/contact-form.php';
include $emifree_contact_form_partial;
?>
			</div>

			<?php /* ----- Right column: contact info cards ----- */ ?>
			<div>
				<h3 class="text-2xl font-bold text-zinc-900 mb-6">Get in touch</h3>
				<div class="space-y-6">
					<?php foreach ( $emifree_contact_info as $emifree_info ) : ?>
						<div class="bg-white rounded-2xl p-6 shadow-lg hover:shadow-xl transition-all duration-300 flex items-start gap-4">
							<div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" style="background: linear-gradient(135deg, #2563eb 0%, #06b6d4 100%); box-shadow: 0 8px 20px rgba(37, 99, 235, 0.2);">
								<svg
									class="w-6 h-6 text-white"
									fill="none"
									stroke="currentColor"
									stroke-width="2"
									stroke-linecap="round"
									stroke-linejoin="round"
									viewBox="0 0 24 24"
									aria-hidden="true"
								>
									<?php echo $emifree_contact_icons[ $emifree_info['icon'] ]; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, SVG markup, controlled. ?>
								</svg>
							</div>
							<div>
								<h4 class="font-semibold text-zinc-900 mb-1">
									<?php echo esc_html( $emifree_info['title'] ); ?>
								</h4>
								<?php if ( ! empty( $emifree_info['href'] ) ) : ?>
									<a
										href="<?php echo esc_url( $emifree_info['href'] ); ?>"
										class="text-slate-700 hover:text-blue-700 transition-colors duration-200"
									>
										<?php echo esc_html( $emifree_info['content'] ); ?>
									</a>
								<?php else : ?>
									<p class="text-slate-700">
										<?php echo esc_html( $emifree_info['content'] ); ?>
									</p>
								<?php endif; ?>
								<p class="text-sm text-slate-500 mt-1">
									<?php echo esc_html( $emifree_info['description'] ); ?>
								</p>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>

		</div>

	</div>
</section>