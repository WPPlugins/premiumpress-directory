<?php
/**
 * Reviews on a listing page: the average, the list and the "write a review" form.
 *
 * Override by copying to yourtheme/premiumpress/reviews.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, stats:array{avg:float, count:int}, reviews:array<int, WP_Comment>} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_id    = (int) $args['post_id'];
$premiumpress_stats = $args['stats'];
$premiumpress_user  = get_current_user_id();
$premiumpress_uid   = wp_unique_id( 'ppd-rv-' );
?>
<section class="ppd-reviews" id="ppd-reviews" aria-labelledby="<?php echo esc_attr( $premiumpress_uid ); ?>-h">
	<h2 id="<?php echo esc_attr( $premiumpress_uid ); ?>-h" class="ppd-section-title"><?php esc_html_e( 'Reviews', 'premiumpress-directory' ); ?></h2>

	<?php if ( $premiumpress_stats['count'] ) : ?>
		<p class="ppd-reviews__summary">
			<span class="ppd-reviews__avg"><?php echo esc_html( number_format_i18n( $premiumpress_stats['avg'], 1 ) ); ?></span>
			<?php echo PremiumPress_Engage::stars( $premiumpress_stats['avg'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stars(). ?>
			<?php /* translators: %s: number of reviews */ ?>
			<span><?php echo esc_html( sprintf( _n( '%s review', '%s reviews', $premiumpress_stats['count'], 'premiumpress-directory' ), number_format_i18n( $premiumpress_stats['count'] ) ) ); ?></span>
		</p>
		<ol class="ppd-reviews__list">
			<?php foreach ( $args['reviews'] as $premiumpress_r ) : ?>
				<li class="ppd-review" id="ppd-review-<?php echo esc_attr( (string) $premiumpress_r->comment_ID ); ?>">
					<p class="ppd-review__head">
						<?php echo PremiumPress_Engage::stars( (float) get_comment_meta( (int) $premiumpress_r->comment_ID, 'rating', true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in stars(). ?>
						<strong><?php echo esc_html( $premiumpress_r->comment_author ); ?></strong>
						<time datetime="<?php echo esc_attr( mysql2date( 'c', $premiumpress_r->comment_date_gmt, false ) ); ?>"><?php echo esc_html( mysql2date( (string) get_option( 'date_format' ), $premiumpress_r->comment_date ) ); ?></time>
					</p>
					<?php if ( '' !== trim( $premiumpress_r->comment_content ) ) : ?>
						<p class="ppd-review__text"><?php echo nl2br( esc_html( $premiumpress_r->comment_content ) ); ?></p>
					<?php endif; ?>
					<?php echo PremiumPress_Engage::reply_html( $premiumpress_r ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in reply_html(). ?>
				</li>
			<?php endforeach; ?>
		</ol>
	<?php else : ?>
		<p class="ppd-reviews__none"><?php esc_html_e( 'No reviews yet.', 'premiumpress-directory' ); ?></p>
	<?php endif; ?>

	<?php if ( ! $premiumpress_user ) : ?>
		<p><a href="<?php echo esc_url( wp_login_url( (string) get_permalink( $premiumpress_id ) . '#ppd-reviews' ) ); ?>"><?php esc_html_e( 'Log in to write a review', 'premiumpress-directory' ); ?></a></p>
	<?php elseif ( (int) get_post_field( 'post_author', $premiumpress_id ) === $premiumpress_user ) : ?>
		<?php // Owners can't review their own listing; nothing to show. ?>
	<?php elseif ( PremiumPress_Engage::has_reviewed( $premiumpress_id, $premiumpress_user ) ) : ?>
		<p class="ppd-reviews__done"><?php esc_html_e( 'Thanks, you\'ve reviewed this.', 'premiumpress-directory' ); ?></p>
	<?php else : ?>
		<details class="ppd-disclosure">
			<summary><?php esc_html_e( 'Write a review', 'premiumpress-directory' ); ?></summary>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-review-form">
				<input type="hidden" name="action" value="<?php echo esc_attr( PremiumPress_Engage::A_REVIEW ); ?>">
				<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $premiumpress_id ); ?>">
				<?php wp_nonce_field( PremiumPress_Engage::A_REVIEW . '_' . $premiumpress_id, '_ppd_nonce' ); ?>
				<?php echo PremiumPress_Antispam::fields( PremiumPress_Engage::A_REVIEW ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>
				<fieldset class="ppd-rate">
					<legend><?php esc_html_e( 'Your rating', 'premiumpress-directory' ); ?></legend>
					<?php for ( $premiumpress_i = 5; $premiumpress_i >= 1; $premiumpress_i-- ) : ?>
						<input type="radio" id="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_i ); ?>" name="ppd_rating" value="<?php echo esc_attr( (string) $premiumpress_i ); ?>" required>
						<?php /* translators: %d: number of stars */ ?>
						<label for="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_i ); ?>" title="<?php echo esc_attr( sprintf( _n( '%d star', '%d stars', $premiumpress_i, 'premiumpress-directory' ), $premiumpress_i ) ); ?>"><span aria-hidden="true">&#9733;</span><span class="screen-reader-text"><?php echo esc_html( sprintf( _n( '%d star', '%d stars', $premiumpress_i, 'premiumpress-directory' ), $premiumpress_i ) ); ?></span></label>
					<?php endfor; ?>
				</fieldset>
				<p class="ppd-form__field">
					<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-text"><?php esc_html_e( 'Your review (optional)', 'premiumpress-directory' ); ?></label>
					<textarea id="<?php echo esc_attr( $premiumpress_uid ); ?>-text" name="ppd_review" rows="4" maxlength="3000"></textarea>
				</p>
				<p><button type="submit" class="ppd-button wp-element-button"><?php esc_html_e( 'Post review', 'premiumpress-directory' ); ?></button></p>
				<p class="ppd-form__help"><?php echo wp_kses_post( PremiumPress_Engage::privacy_note( __( 'Your name, rating and review are shown publicly on this page.', 'premiumpress-directory' ) ) ); ?></p>
			</form>
		</details>
	<?php endif; ?>
</section>
