<?php
/**
 * Category, location and tag pages on classic themes: the theme's header and
 * footer around the directory's own search and card grid, already filtered to
 * that term. Block themes use templates/block/archive-listing.html instead.
 *
 * Override by copying to yourtheme/premiumpress/archive-listing.php, or give
 * the theme its own taxonomy-listing_category.php (that one always wins).
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

get_header();
$premiumpress_term = PremiumPress_Search::archive_term();
?>
<main id="primary" class="ppd-archive">
	<?php if ( $premiumpress_term ) : ?>
		<header class="ppd-archive__head">
			<h1 class="ppd-archive__title"><?php echo esc_html( $premiumpress_term->name ); ?></h1>
			<?php if ( '' !== trim( $premiumpress_term->description ) ) : ?>
				<div class="ppd-archive__desc"><?php echo wp_kses_post( wpautop( $premiumpress_term->description ) ); ?></div>
			<?php endif; ?>
		</header>
	<?php endif; ?>
	<?php echo PremiumPress_Search::render( array() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in render(). ?>
</main>
<?php
get_footer();
