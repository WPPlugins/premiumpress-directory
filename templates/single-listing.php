<?php
/**
 * Single listing: the description plus gallery, details and opening hours.
 *
 * Override by copying to yourtheme/premiumpress/single-listing.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, content:string} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_id      = (int) $args['post_id'];
$premiumpress_images  = PremiumPress_Listing::image_ids( $premiumpress_id );
$premiumpress_address = PremiumPress_Profiles::has_section( 'location' ) ? PremiumPress_Listing::address( $premiumpress_id ) : '';
$premiumpress_contact = PremiumPress_Profiles::has_section( 'contact' );
$premiumpress_phone   = $premiumpress_contact ? (string) get_post_meta( $premiumpress_id, 'phone', true ) : '';
$premiumpress_email   = $premiumpress_contact ? (string) get_post_meta( $premiumpress_id, 'email', true ) : '';
$premiumpress_website = $premiumpress_contact ? (string) get_post_meta( $premiumpress_id, 'website', true ) : '';

// The active profile's own fields that have a value, e.g. Price range, Parking.
$premiumpress_details = array();
foreach ( PremiumPress_Profiles::fields() as $premiumpress_key => $premiumpress_field ) {
	$premiumpress_value = PremiumPress_Profiles::display_value( $premiumpress_field, (string) get_post_meta( $premiumpress_id, $premiumpress_key, true ) );
	if ( '' !== $premiumpress_value ) {
		$premiumpress_details[ (string) $premiumpress_field['label'] ] = $premiumpress_value;
	}
}
$premiumpress_hours   = PremiumPress_Profiles::has_section( 'hours' ) ? PremiumPress_Meta::hours( $premiumpress_id ) : array();
$premiumpress_open    = PremiumPress_Listing::open_now( $premiumpress_id );
$premiumpress_cats    = get_the_terms( $premiumpress_id, PremiumPress_Post_Types::TAX_CATEGORY );
$premiumpress_locs    = get_the_terms( $premiumpress_id, PremiumPress_Post_Types::TAX_LOCATION );
$premiumpress_point   = PremiumPress_Profiles::has_section( 'location' ) ? PremiumPress_Map::point( $premiumpress_id ) : null;
$premiumpress_rating  = PremiumPress_Engage::stats( $premiumpress_id );

// The theme already shows the featured image, so the gallery lists the others.
$premiumpress_featured = (int) get_post_thumbnail_id( $premiumpress_id );
$premiumpress_gallery  = array_values(
	array_filter(
		$premiumpress_images,
		static function ( $id ) use ( $premiumpress_featured ) {
			return $id !== $premiumpress_featured;
		}
	)
);
?>
<div class="ppd ppd-single">
	<?php echo PremiumPress_Engage::flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in flash(). ?>
	<div class="ppd-single__bar">
		<ul class="ppd-chips" aria-label="<?php esc_attr_e( 'Categories and locations', 'premiumpress-directory' ); ?>">
			<?php if ( PremiumPress_Lifecycle::is_featured( $premiumpress_id ) ) : ?>
				<li><span class="ppd-chip ppd-chip--featured"><?php esc_html_e( 'Featured', 'premiumpress-directory' ); ?></span></li>
			<?php endif; ?>
			<?php if ( $premiumpress_rating['count'] ) : ?>
				<li><a class="ppd-chip ppd-chip--rating" href="#ppd-reviews">&#9733; <?php echo esc_html( number_format_i18n( $premiumpress_rating['avg'], 1 ) . ' (' . number_format_i18n( $premiumpress_rating['count'] ) . ')' ); ?></a></li>
			<?php endif; ?>
			<?php foreach ( array_merge( is_array( $premiumpress_cats ) ? $premiumpress_cats : array(), is_array( $premiumpress_locs ) ? $premiumpress_locs : array() ) as $premiumpress_term ) : ?>
				<li><a class="ppd-chip" href="<?php echo esc_url( (string) get_term_link( $premiumpress_term ) ); ?>"><?php echo esc_html( $premiumpress_term->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php echo PremiumPress_Engage::fav_button( $premiumpress_id, 'ppd-fav-form--single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
	</div>

	<?php if ( $premiumpress_gallery ) : ?>
		<div class="ppd-gallery">
			<?php foreach ( $premiumpress_gallery as $premiumpress_img ) : ?>
				<a class="ppd-gallery__item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $premiumpress_img, 'large' ) ); ?>">
					<?php echo wp_get_attachment_image( $premiumpress_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="ppd-single__body">
		<div class="ppd-single__main">
			<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content. ?>
			<?php echo PremiumPress_Engage::reviews_html( $premiumpress_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>
		</div>

		<?php // The sidebar always has at least the report link. ?>
			<aside class="ppd-single__side">
				<?php if ( $premiumpress_details ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title"><?php esc_html_e( 'Details', 'premiumpress-directory' ); ?></h2>
						<dl class="ppd-details">
							<?php foreach ( $premiumpress_details as $premiumpress_label => $premiumpress_value ) : ?>
								<dt><?php echo esc_html( $premiumpress_label ); ?></dt>
								<dd><?php echo esc_html( $premiumpress_value ); ?></dd>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>

				<?php if ( $premiumpress_address || $premiumpress_phone || $premiumpress_email || $premiumpress_website ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title"><?php esc_html_e( 'Contact', 'premiumpress-directory' ); ?></h2>
						<dl class="ppd-details">
							<?php if ( $premiumpress_address ) : ?>
								<dt><?php esc_html_e( 'Address', 'premiumpress-directory' ); ?></dt>
								<dd><?php echo esc_html( $premiumpress_address ); ?></dd>
							<?php endif; ?>
							<?php if ( $premiumpress_phone ) : ?>
								<dt><?php esc_html_e( 'Phone', 'premiumpress-directory' ); ?></dt>
								<dd><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $premiumpress_phone ) ); ?>"><?php echo esc_html( $premiumpress_phone ); ?></a></dd>
							<?php endif; ?>
							<?php if ( $premiumpress_email ) : ?>
								<dt><?php esc_html_e( 'Email', 'premiumpress-directory' ); ?></dt>
								<dd><a href="<?php echo esc_url( 'mailto:' . antispambot( sanitize_email( $premiumpress_email ) ) ); ?>"><?php echo esc_html( antispambot( sanitize_email( $premiumpress_email ) ) ); ?></a></dd>
							<?php endif; ?>
							<?php if ( $premiumpress_website ) : ?>
								<dt><?php esc_html_e( 'Website', 'premiumpress-directory' ); ?></dt>
								<dd><a href="<?php echo esc_url( $premiumpress_website ); ?>" rel="nofollow ugc noopener" target="_blank"><?php echo esc_html( (string) preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $premiumpress_website ) ) ); ?></a></dd>
							<?php endif; ?>
						</dl>
					</section>
				<?php endif; ?>

				<?php if ( $premiumpress_point ) : ?>
					<section class="ppd-card-box ppd-card-box--map">
						<?php echo PremiumPress_Map::markup( array( $premiumpress_point ), 'ppd-map--single', __( 'Location map', 'premiumpress-directory' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup(). ?>
						<a class="ppd-directions" href="<?php echo esc_url( 'https://www.openstreetmap.org/directions?to=' . rawurlencode( $premiumpress_point['lat'] . ',' . $premiumpress_point['lng'] ) ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Get directions', 'premiumpress-directory' ); ?></a>
					</section>
				<?php endif; ?>

				<?php if ( $premiumpress_hours ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title">
							<?php esc_html_e( 'Opening hours', 'premiumpress-directory' ); ?>
							<?php if ( null !== $premiumpress_open ) : ?>
								<span class="ppd-badge <?php echo $premiumpress_open ? 'is-open' : 'is-closed'; ?>"><?php echo $premiumpress_open ? esc_html__( 'Open now', 'premiumpress-directory' ) : esc_html__( 'Closed now', 'premiumpress-directory' ); ?></span>
							<?php endif; ?>
						</h2>
						<table class="ppd-hours-table">
							<tbody>
								<?php
								$premiumpress_today = strtolower( current_datetime()->format( 'D' ) );
								foreach ( PremiumPress_Meta::days() as $premiumpress_day => $premiumpress_label ) :
									$premiumpress_d = $premiumpress_hours[ $premiumpress_day ] ?? array();
									?>
									<tr<?php echo $premiumpress_day === $premiumpress_today ? ' class="is-today"' : ''; ?>>
										<th scope="row"><?php echo esc_html( $premiumpress_label ); ?></th>
										<td>
											<?php
											if ( empty( $premiumpress_d['open'] ) ) {
												esc_html_e( 'Closed', 'premiumpress-directory' );
											} elseif ( ! empty( $premiumpress_d['h24'] ) ) {
												esc_html_e( 'Open 24 hours', 'premiumpress-directory' );
											} else {
												echo esc_html( implode( ', ', array_map( array( 'PremiumPress_Listing', 'format_range' ), $premiumpress_d['ranges'] ) ) );
											}
											?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</section>
				<?php endif; ?>

				<?php echo PremiumPress_Frontend::template( 'listing-forms', array( 'post_id' => $premiumpress_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>
			</aside>
	</div>
</div>
