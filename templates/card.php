<?php
/**
 * One listing card in a grid.
 *
 * Override by copying to yourtheme/premiumpress/card.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, excerpt:bool, distance?:string} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_id    = (int) $args['post_id'];
$premiumpress_link  = get_permalink( $premiumpress_id );
$premiumpress_img   = PremiumPress_Listing::primary_image_id( $premiumpress_id );
$premiumpress_cat   = PremiumPress_Listing::category( $premiumpress_id );
$premiumpress_place = PremiumPress_Listing::place( $premiumpress_id );
$premiumpress_open  = PremiumPress_Profiles::has_section( 'hours' ) ? PremiumPress_Listing::open_now( $premiumpress_id ) : null;

// Profile fields marked for cards, e.g. Price and Condition on a classifieds site.
$premiumpress_facts = array();
foreach ( PremiumPress_Profiles::fields() as $premiumpress_key => $premiumpress_field ) {
	if ( ! empty( $premiumpress_field['card'] ) ) {
		$premiumpress_value = PremiumPress_Profiles::display_value( $premiumpress_field, (string) get_post_meta( $premiumpress_id, $premiumpress_key, true ) );
		if ( '' !== $premiumpress_value ) {
			$premiumpress_facts[] = $premiumpress_value;
		}
	}
}
?>
<article class="ppd-card">
	<a class="ppd-card__media" href="<?php echo esc_url( (string) $premiumpress_link ); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( $premiumpress_img ) : ?>
			<?php echo wp_get_attachment_image( $premiumpress_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
		<?php else : ?>
			<span class="ppd-card__placeholder">
				<svg viewBox="0 0 24 24" width="40" height="40" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 12 6.5a2.5 2.5 0 0 1 0 5Z"/></svg>
			</span>
		<?php endif; ?>
		<?php if ( PremiumPress_Lifecycle::is_featured( $premiumpress_id ) ) : ?>
			<span class="ppd-badge ppd-badge--featured"><?php esc_html_e( 'Featured', 'premiumpress-directory' ); ?></span>
		<?php elseif ( null !== $premiumpress_open ) : ?>
			<span class="ppd-badge <?php echo $premiumpress_open ? 'is-open' : 'is-closed'; ?>"><?php echo $premiumpress_open ? esc_html__( 'Open now', 'premiumpress-directory' ) : esc_html__( 'Closed', 'premiumpress-directory' ); ?></span>
		<?php endif; ?>
	</a>
	<?php echo PremiumPress_Engage::fav_button( $premiumpress_id, 'ppd-fav-form--card' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
	<div class="ppd-card__body">
		<?php if ( $premiumpress_cat ) : ?>
			<p class="ppd-card__cat"><?php echo esc_html( $premiumpress_cat->name ); ?></p>
		<?php endif; ?>
		<h3 class="ppd-card__title"><a href="<?php echo esc_url( (string) $premiumpress_link ); ?>"><?php echo esc_html( get_the_title( $premiumpress_id ) ); ?></a></h3>
		<?php if ( $premiumpress_facts ) : ?>
			<p class="ppd-card__facts"><?php echo esc_html( implode( ' · ', $premiumpress_facts ) ); ?></p>
		<?php endif; ?>
		<?php if ( '' !== $premiumpress_place || ! empty( $args['distance'] ) ) : ?>
			<p class="ppd-card__place">
				<?php echo esc_html( $premiumpress_place ); ?>
				<?php if ( ! empty( $args['distance'] ) ) : ?>
					<span class="ppd-card__distance"><?php echo esc_html( (string) $args['distance'] ); ?></span>
				<?php endif; ?>
			</p>
		<?php endif; ?>
		<?php if ( ! empty( $args['excerpt'] ) ) : ?>
			<p class="ppd-card__excerpt"><?php echo esc_html( wp_trim_words( has_excerpt( $premiumpress_id ) ? get_the_excerpt( $premiumpress_id ) : wp_strip_all_tags( (string) get_post_field( 'post_content', $premiumpress_id ) ), 18 ) ); ?></p>
		<?php endif; ?>
	</div>
</article>
