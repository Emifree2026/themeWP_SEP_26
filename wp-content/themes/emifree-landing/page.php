<?php
/**
 * Default page template, fallback for any page that doesn't match a
 * more specific template (page-{slug}.php).
 *
 * In practice, every page we ship uses a page-{slug}.php shim that
 * delegates to a template part (page-impressum.php, page-privacy.php,
 * etc.). This file is the safety net.
 */

get_header();

/**
 * Elementor-built pages render full-bleed.
 *
 * The generic page chrome below — the page title as an <h1>, the "Back to
 * home" link, the max-w-3xl centred column and the py-24 section padding —
 * exists for prose pages. An Elementor document owns its own layout: its
 * hero is `width:100%` with `min-height:100dvh` and expects to start at
 * the top of the viewport, the way front-page.php's hero does. Boxing it
 * into a 768px column both narrows it and pushes it 96px down the page.
 *
 * So an Elementor-built page skips the chrome entirely and renders only
 * the document. Every other page is untouched.
 *
 * The `elementor/loaded` check is the guard that keeps the theme usable on
 * a WordPress install where Elementor is not installed. The `_elementor_edit_mode`
 * meta can survive an Elementor uninstall (or arrive with an imported page),
 * and without this check such a page would render its empty post_content
 * inside a bare <main> — a blank screen with only the header and footer.
 * With the check, a page whose builder is gone falls back to the generic
 * chrome below and shows its title like any other page.
 */
$emifree_is_elementor_page = is_page()
	&& did_action( 'elementor/loaded' )
	&& 'builder' === get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true );
?>

<main>
	<?php if ( $emifree_is_elementor_page ) : ?>
		<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
			<?php the_content(); ?>
		<?php endwhile; endif; ?>
	<?php else : ?>
		<section class="py-24 bg-white">
			<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="inline-flex items-center gap-2 text-blue-700 hover:text-blue-800 font-medium mb-6 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 rounded">
					<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 12H5"></path>
						<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m12 19-7-7 7-7"></path>
					</svg>
					Back to home
				</a>

				<?php if ( have_posts() ) : while ( have_posts() ) : the_post(); ?>
					<article>
						<h1 class="text-4xl md:text-5xl font-bold text-zinc-900 mb-6"><?php the_title(); ?></h1>
						<div class="text-zinc-700 leading-relaxed text-lg">
							<?php the_content(); ?>
						</div>
					</article>
				<?php endwhile; endif; ?>
			</div>
		</section>
	<?php endif; ?>
</main>

<?php get_footer();