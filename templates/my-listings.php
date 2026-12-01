<?php
/**
 * A member's own items, plus the items they have saved.
 *
 * Override by copying to yourtheme/premiumpress/my-listings.php.
 *
 * @package PremiumPress
 *
 * @var array{user_id:int} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_profile = PremiumPress_Profiles::current();
$premiumpress_submit  = PremiumPress_Pages::url( 'submit' );
$premiumpress_items   = get_posts(
	array(
		'post_type'      => PremiumPress_Post_Types::TYPE,
		'post_status'    => array( 'publish', 'pending', 'draft' ),
		'author'         => (int) $args['user_id'],
		'posts_per_page' => 100,
		'orderby'        => 'date',
		'order'          => 'DESC',
	)
);
$premiumpress_saved = PremiumPress_Engage::favourite_ids( (int) $args['user_id'] );
?>
<div class="ppd ppd-account">
	<div class="ppd-account__head">
		<?php /* translators: %s: plural item name, e.g. Listings */ ?>
		<h2 class="ppd-account__title"><?php echo esc_html( sprintf( __( 'Your %s', 'premiumpress-directory' ), mb_strtolower( (string) $premiumpress_profile['plural'] ) ) ); ?></h2>
		<?php if ( '' !== $premiumpress_submit ) : ?>
			<?php /* translators: %s: item name */ ?>
			<a class="ppd-button wp-element-button" href="<?php echo esc_url( $premiumpress_submit ); ?>"><?php echo esc_html( sprintf( __( 'Add a %s', 'premiumpress-directory' ), mb_strtolower( (string) $premiumpress_profile['singular'] ) ) ); ?></a>
		<?php endif; ?>
	</div>

	<?php if ( ! $premiumpress_items ) : ?>
		<?php /* translators: %s: plural item name */ ?>
		<p class="ppd-empty"><?php echo esc_html( sprintf( __( 'You haven\'t added any %s yet.', 'premiumpress-directory' ), mb_strtolower( (string) $premiumpress_profile['plural'] ) ) ); ?></p>
	<?php else : ?>
		<ul class="ppd-account__list">
			<?php
			foreach ( $premiumpress_items as $premiumpress_item ) :
				$premiumpress_id      = (int) $premiumpress_item->ID;
				$premiumpress_expired = PremiumPress_Lifecycle::is_expired( $premiumpress_id );
				$premiumpress_exp     = PremiumPress_Lifecycle::expires( $premiumpress_id );
				if ( $premiumpress_expired ) {
					$premiumpress_state = array( 'expired', __( 'Expired', 'premiumpress-directory' ) );
				} elseif ( 'pending' === $premiumpress_item->post_status ) {
					$premiumpress_state = array( 'pending', __( 'Waiting for approval', 'premiumpress-directory' ) );
				} elseif ( 'draft' === $premiumpress_item->post_status ) {
					$premiumpress_state = array( 'draft', __( 'Draft', 'premiumpress-directory' ) );
				} else {
					$premiumpress_state = array( 'live', __( 'Live', 'premiumpress-directory' ) );
				}
				$premiumpress_img = PremiumPress_Listing::primary_image_id( $premiumpress_id );
				?>
				<li class="ppd-account__item">
					<span class="ppd-account__thumb"><?php echo $premiumpress_img ? wp_get_attachment_image( $premiumpress_img, 'thumbnail' ) : ''; ?></span>
					<span class="ppd-account__main">
						<strong><?php echo esc_html( get_the_title( $premiumpress_item ) ); ?></strong>
						<span class="ppd-account__meta">
							<span class="ppd-status ppd-status--<?php echo esc_attr( $premiumpress_state[0] ); ?>"><?php echo esc_html( $premiumpress_state[1] ); ?></span>
							<?php if ( $premiumpress_exp && ! $premiumpress_expired ) : ?>
								<?php /* translators: %s: date */ ?>
								<span><?php echo esc_html( sprintf( __( 'Expires %s', 'premiumpress-directory' ), wp_date( (string) get_option( 'date_format' ), $premiumpress_exp ) ) ); ?></span>
							<?php endif; ?>
						</span>
					</span>
					<span class="ppd-account__actions">
						<?php if ( 'publish' === $premiumpress_item->post_status ) : ?>
							<a href="<?php echo esc_url( (string) get_permalink( $premiumpress_item ) ); ?>"><?php esc_html_e( 'View', 'premiumpress-directory' ); ?></a>
						<?php endif; ?>
						<?php if ( '' !== $premiumpress_submit ) : ?>
							<a href="<?php echo esc_url( add_query_arg( 'edit', $premiumpress_id, $premiumpress_submit ) ); ?>"><?php esc_html_e( 'Edit', 'premiumpress-directory' ); ?></a>
						<?php endif; ?>
						<?php if ( $premiumpress_expired ) : ?>
							<a href="<?php echo esc_url( PremiumPress_Submit::item_url( $premiumpress_id, 'renew' ) ); ?>"><?php esc_html_e( 'Renew', 'premiumpress-directory' ); ?></a>
						<?php endif; ?>
						<?php /* translators: %s: item title */ ?>
						<a class="ppd-account__delete" href="<?php echo esc_url( PremiumPress_Submit::item_url( $premiumpress_id, 'delete' ) ); ?>" data-ppd-confirm="<?php echo esc_attr( sprintf( __( 'Delete "%s"? This can\'t be undone from here.', 'premiumpress-directory' ), get_the_title( $premiumpress_item ) ) ); ?>"><?php esc_html_e( 'Delete', 'premiumpress-directory' ); ?></a>
					</span>
				</li>
			<?php endforeach; ?>
		</ul>
	<?php endif; ?>

	<h2 class="ppd-account__title ppd-account__title--saved"><?php esc_html_e( 'Saved', 'premiumpress-directory' ); ?></h2>
	<?php
	// Saved items that are no longer published (deleted, expired, waiting for approval) are left out by the
	// query, so show the hint whenever nothing is left to list, not only when nothing was saved.
	$premiumpress_q = $premiumpress_saved
		? new WP_Query(
			array(
				'post_type'      => PremiumPress_Post_Types::TYPE,
				'post_status'    => 'publish',
				'post__in'       => $premiumpress_saved,
				'orderby'        => 'post__in',
				'posts_per_page' => 48,
			)
		)
		: null;
	?>
	<?php if ( ! $premiumpress_q || ! $premiumpress_q->have_posts() ) : ?>
		<p class="ppd-empty"><?php esc_html_e( 'Tap the heart on anything you like to save it here.', 'premiumpress-directory' ); ?></p>
	<?php else : ?>
		<?php echo PremiumPress_Listings_Grid::cards( $premiumpress_q, false, 3 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- templates escape. ?>
	<?php endif; ?>
</div>
