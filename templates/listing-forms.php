<?php
/**
 * Contact-the-owner form and "Report this" on a listing page.
 *
 * Override by copying to yourtheme/premiumpress/listing-forms.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_id      = (int) $args['post_id'];
$premiumpress_uid     = wp_unique_id( 'ppd-lf-' );
$premiumpress_user    = wp_get_current_user();
$premiumpress_contact = PremiumPress_Profiles::has_section( 'contact' ) && '' !== PremiumPress_Engage::contact_email( $premiumpress_id )
	&& (int) get_post_field( 'post_author', $premiumpress_id ) !== get_current_user_id();
?>
<?php if ( $premiumpress_contact ) : ?>
	<section class="ppd-card-box" id="ppd-contact">
		<h2 class="ppd-card-box__title"><?php esc_html_e( 'Send a message', 'premiumpress-directory' ); ?></h2>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-form--compact">
			<input type="hidden" name="action" value="<?php echo esc_attr( PremiumPress_Engage::A_CONTACT ); ?>">
			<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $premiumpress_id ); ?>">
			<?php wp_nonce_field( PremiumPress_Engage::A_CONTACT . '_' . $premiumpress_id, '_ppd_nonce' ); ?>
			<?php echo PremiumPress_Antispam::fields( PremiumPress_Engage::A_CONTACT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-name"><?php esc_html_e( 'Your name', 'premiumpress-directory' ); ?></label>
				<input type="text" id="<?php echo esc_attr( $premiumpress_uid ); ?>-name" name="ppd_name" required autocomplete="name" value="<?php echo esc_attr( $premiumpress_user->exists() ? $premiumpress_user->display_name : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-email"><?php esc_html_e( 'Your email', 'premiumpress-directory' ); ?></label>
				<input type="email" id="<?php echo esc_attr( $premiumpress_uid ); ?>-email" name="ppd_email" required autocomplete="email" value="<?php echo esc_attr( $premiumpress_user->exists() ? $premiumpress_user->user_email : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-msg"><?php esc_html_e( 'Message', 'premiumpress-directory' ); ?></label>
				<textarea id="<?php echo esc_attr( $premiumpress_uid ); ?>-msg" name="ppd_message" rows="4" required minlength="10" maxlength="3000"></textarea>
			</p>
			<p><button type="submit" class="ppd-button wp-element-button"><?php esc_html_e( 'Send', 'premiumpress-directory' ); ?></button></p>
			<p class="ppd-form__help"><?php echo wp_kses_post( PremiumPress_Engage::privacy_note( __( 'Your message and email address go straight to the owner by email.', 'premiumpress-directory' ) ) ); ?></p>
		</form>
	</section>
<?php endif; ?>

<details class="ppd-disclosure ppd-report" id="ppd-report">
	<summary><?php esc_html_e( 'Report this', 'premiumpress-directory' ); ?></summary>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="ppd-form ppd-form--compact">
		<input type="hidden" name="action" value="<?php echo esc_attr( PremiumPress_Engage::A_REPORT ); ?>">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $premiumpress_id ); ?>">
		<?php wp_nonce_field( PremiumPress_Engage::A_REPORT . '_' . $premiumpress_id, '_ppd_nonce' ); ?>
		<?php echo PremiumPress_Antispam::fields( PremiumPress_Engage::A_REPORT ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>
		<fieldset class="ppd-form__field">
			<legend><?php esc_html_e( 'What\'s wrong?', 'premiumpress-directory' ); ?></legend>
			<?php foreach ( PremiumPress_Engage::report_reasons() as $premiumpress_key => $premiumpress_label ) : ?>
				<label class="ppd-form__radio"><input type="radio" name="ppd_reason" value="<?php echo esc_attr( $premiumpress_key ); ?>" required> <?php echo esc_html( $premiumpress_label ); ?></label>
			<?php endforeach; ?>
		</fieldset>
		<p class="ppd-form__field">
			<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-note"><?php esc_html_e( 'Details (optional)', 'premiumpress-directory' ); ?></label>
			<textarea id="<?php echo esc_attr( $premiumpress_uid ); ?>-note" name="ppd_note" rows="3" maxlength="1000"></textarea>
		</p>
		<p><button type="submit" class="ppd-button ppd-button--ghost"><?php esc_html_e( 'Send report', 'premiumpress-directory' ); ?></button></p>
	</form>
</details>
