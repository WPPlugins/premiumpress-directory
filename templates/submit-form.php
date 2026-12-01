<?php
/**
 * Front-end add / edit form.
 *
 * Override by copying to yourtheme/premiumpress/submit-form.php. Keep the field
 * names: PremiumPress_Submit::handle() reads them.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, action:string} $args
 */

defined( 'ABSPATH' ) || exit;

$premiumpress_id      = (int) $args['post_id'];
$premiumpress_post    = $premiumpress_id ? get_post( $premiumpress_id ) : null;
$premiumpress_profile = PremiumPress_Profiles::current();
$premiumpress_one     = mb_strtolower( (string) $premiumpress_profile['singular'] );
$premiumpress_uid     = wp_unique_id( 'ppd-sub-' );
$premiumpress_meta    = static function ( $key ) use ( $premiumpress_id ) {
	return $premiumpress_id ? (string) get_post_meta( $premiumpress_id, $key, true ) : '';
};
$premiumpress_term    = static function ( $tax ) use ( $premiumpress_id ) {
	$t = $premiumpress_id ? get_the_terms( $premiumpress_id, $tax ) : false;
	if ( ! $premiumpress_id && PremiumPress_Post_Types::TAX_LOCATION === $tax ) {
		return PremiumPress_Wizard::home_place(); // New listings start in the town picked in setup.
	}
	return is_array( $t ) && $t ? (int) $t[0]->term_id : 0;
};
$premiumpress_images  = $premiumpress_id ? PremiumPress_Listing::image_ids( $premiumpress_id ) : array();
$premiumpress_terms   = PremiumPress_Settings::get()['terms_page'];
?>
<div class="ppd ppd-submit">
	<?php if ( $premiumpress_post ) : ?>
		<p class="ppd-submit__status">
			<?php
			$premiumpress_status = get_post_status_object( (string) $premiumpress_post->post_status );
			/* translators: %s: status, e.g. Pending */
			echo esc_html( sprintf( __( 'Status: %s', 'premiumpress-directory' ), $premiumpress_status ? $premiumpress_status->label : $premiumpress_post->post_status ) );
			if ( 'publish' === $premiumpress_post->post_status ) {
				echo ' &middot; <a href="' . esc_url( (string) get_permalink( $premiumpress_post ) ) . '">' . esc_html__( 'View', 'premiumpress-directory' ) . '</a>';
			}
			?>
		</p>
	<?php endif; ?>

	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data" class="ppd-form">
		<input type="hidden" name="action" value="<?php echo esc_attr( $args['action'] ); ?>">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( (string) $premiumpress_id ); ?>">
		<?php wp_nonce_field( $args['action'], '_ppd_nonce' ); ?>
		<?php echo PremiumPress_Antispam::fields( $args['action'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fields(). ?>

		<fieldset class="ppd-form__group">
			<legend><?php esc_html_e( 'About', 'premiumpress-directory' ); ?></legend>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-title"><?php esc_html_e( 'Title', 'premiumpress-directory' ); ?> <span class="ppd-req" aria-hidden="true">*</span></label>
				<input type="text" id="<?php echo esc_attr( $premiumpress_uid ); ?>-title" name="ppd_title" required maxlength="200" value="<?php echo esc_attr( $premiumpress_post ? $premiumpress_post->post_title : '' ); ?>">
			</p>
			<p class="ppd-form__field">
				<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-desc"><?php esc_html_e( 'Description', 'premiumpress-directory' ); ?></label>
				<textarea id="<?php echo esc_attr( $premiumpress_uid ); ?>-desc" name="ppd_description" rows="7"><?php echo esc_textarea( $premiumpress_post ? wp_strip_all_tags( (string) $premiumpress_post->post_content ) : '' ); ?></textarea>
			</p>
			<div class="ppd-form__row">
				<?php
				foreach ( array(
					'ppd_cat' => array( PremiumPress_Post_Types::TAX_CATEGORY, __( 'Category', 'premiumpress-directory' ) ),
					'ppd_loc' => array( PremiumPress_Post_Types::TAX_LOCATION, __( 'Location', 'premiumpress-directory' ) ),
				) as $premiumpress_name => $premiumpress_tax ) :
					if ( 'ppd_loc' === $premiumpress_name && ! PremiumPress_Profiles::has_section( 'location' ) ) {
						continue;
					}
					$premiumpress_list = get_terms(
						array(
							'taxonomy'   => $premiumpress_tax[0],
							'hide_empty' => false,
						)
					);
					if ( ! is_array( $premiumpress_list ) || ! $premiumpress_list ) {
						continue;
					}
					?>
					<p class="ppd-form__field">
						<label for="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_name ); ?>"><?php echo esc_html( $premiumpress_tax[1] ); ?></label>
						<select id="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_name ); ?>" name="<?php echo esc_attr( $premiumpress_name ); ?>">
							<option value=""><?php esc_html_e( '— Choose —', 'premiumpress-directory' ); ?></option>
							<?php foreach ( $premiumpress_list as $premiumpress_t ) : ?>
								<option value="<?php echo esc_attr( (string) $premiumpress_t->term_id ); ?>" <?php selected( $premiumpress_t->term_id, $premiumpress_term( $premiumpress_tax[0] ) ); ?>><?php echo esc_html( $premiumpress_t->name ); ?></option>
							<?php endforeach; ?>
						</select>
					</p>
				<?php endforeach; ?>
			</div>
		</fieldset>

		<?php if ( PremiumPress_Profiles::fields() ) : ?>
			<fieldset class="ppd-form__group">
				<legend><?php esc_html_e( 'Details', 'premiumpress-directory' ); ?></legend>
				<div class="ppd-form__row">
					<?php
					foreach ( PremiumPress_Profiles::fields() as $premiumpress_key => $premiumpress_field ) :
						$premiumpress_value = $premiumpress_meta( $premiumpress_key );
						$premiumpress_fid   = $premiumpress_uid . '-f-' . $premiumpress_key;
						$premiumpress_type  = (string) ( $premiumpress_field['type'] ?? 'text' );
						$premiumpress_label = (string) $premiumpress_field['label'] . ( ! empty( $premiumpress_field['money'] ) ? ' (' . PremiumPress_Profiles::currency_symbol() . ')' : '' );
						$premiumpress_req   = ! empty( $premiumpress_field['required'] );
						?>
						<?php if ( 'title' === $premiumpress_type ) : ?>
							<h3 class="ppd-form__caption ppd-form__field--wide"><?php echo esc_html( $premiumpress_label ); ?></h3>
						<?php elseif ( 'radio' === $premiumpress_type ) : ?>
							<fieldset class="ppd-form__field ppd-form__field--wide">
								<legend><?php echo esc_html( $premiumpress_label ); ?><?php echo $premiumpress_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></legend>
								<div class="ppd-form__checks">
									<?php foreach ( (array) $premiumpress_field['options'] as $premiumpress_opt ) : ?>
										<label><input type="radio" name="ppd_f[<?php echo esc_attr( $premiumpress_key ); ?>]" value="<?php echo esc_attr( $premiumpress_opt ); ?>" <?php checked( $premiumpress_opt, $premiumpress_value ); ?><?php echo $premiumpress_req ? ' required' : ''; ?>> <?php echo esc_html( $premiumpress_opt ); ?></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php elseif ( 'textarea' === $premiumpress_type ) : ?>
							<p class="ppd-form__field ppd-form__field--wide">
								<label for="<?php echo esc_attr( $premiumpress_fid ); ?>"><?php echo esc_html( $premiumpress_label ); ?><?php echo $premiumpress_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<textarea id="<?php echo esc_attr( $premiumpress_fid ); ?>" name="ppd_f[<?php echo esc_attr( $premiumpress_key ); ?>]" rows="4"<?php echo $premiumpress_req ? ' required' : ''; ?>><?php echo esc_textarea( $premiumpress_value ); ?></textarea>
								<?php if ( ! empty( $premiumpress_field['help'] ) ) : ?>
									<span class="ppd-form__help"><?php echo esc_html( (string) $premiumpress_field['help'] ); ?></span>
								<?php endif; ?>
							</p>
						<?php elseif ( 'checkbox' === $premiumpress_type ) : ?>
							<fieldset class="ppd-form__field ppd-form__field--wide">
								<legend><?php echo esc_html( $premiumpress_label ); ?><?php echo $premiumpress_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></legend>
								<div class="ppd-form__checks">
									<?php foreach ( (array) $premiumpress_field['options'] as $premiumpress_opt ) : ?>
										<label><input type="checkbox" name="ppd_f[<?php echo esc_attr( $premiumpress_key ); ?>][]" value="<?php echo esc_attr( $premiumpress_opt ); ?>" <?php checked( in_array( $premiumpress_opt, array_map( 'trim', explode( ',', $premiumpress_value ) ), true ) ); ?>> <?php echo esc_html( $premiumpress_opt ); ?></label>
									<?php endforeach; ?>
								</div>
							</fieldset>
						<?php elseif ( 'select' === $premiumpress_type ) : ?>
							<p class="ppd-form__field">
								<label for="<?php echo esc_attr( $premiumpress_fid ); ?>"><?php echo esc_html( $premiumpress_label ); ?><?php echo $premiumpress_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<select id="<?php echo esc_attr( $premiumpress_fid ); ?>" name="ppd_f[<?php echo esc_attr( $premiumpress_key ); ?>]"<?php echo $premiumpress_req ? ' required' : ''; ?>>
									<option value=""><?php esc_html_e( '— Choose —', 'premiumpress-directory' ); ?></option>
									<?php foreach ( (array) $premiumpress_field['options'] as $premiumpress_opt ) : ?>
										<option value="<?php echo esc_attr( $premiumpress_opt ); ?>" <?php selected( $premiumpress_opt, $premiumpress_value ); ?>><?php echo esc_html( $premiumpress_opt ); ?></option>
									<?php endforeach; ?>
								</select>
							</p>
						<?php else : ?>
							<p class="ppd-form__field">
								<label for="<?php echo esc_attr( $premiumpress_fid ); ?>"><?php echo esc_html( $premiumpress_label ); ?><?php echo $premiumpress_req ? ' <span class="ppd-req" aria-hidden="true">*</span>' : ''; ?></label>
								<input type="<?php echo esc_attr( in_array( $premiumpress_type, array( 'number', 'url', 'date' ), true ) ? $premiumpress_type : 'text' ); ?>" id="<?php echo esc_attr( $premiumpress_fid ); ?>" name="ppd_f[<?php echo esc_attr( $premiumpress_key ); ?>]" value="<?php echo esc_attr( $premiumpress_value ); ?>"<?php echo 'number' === $premiumpress_type ? ' min="0" step="any"' : ''; ?><?php echo $premiumpress_req ? ' required' : ''; ?>>
								<?php if ( ! empty( $premiumpress_field['help'] ) ) : ?>
									<span class="ppd-form__help"><?php echo esc_html( (string) $premiumpress_field['help'] ); ?></span>
								<?php endif; ?>
							</p>
						<?php endif; ?>
					<?php endforeach; ?>
				</div>
			</fieldset>
		<?php endif; ?>

		<?php
		$premiumpress_groups = array();
		if ( PremiumPress_Profiles::has_section( 'contact' ) ) {
			$premiumpress_groups[ __( 'Contact', 'premiumpress-directory' ) ] = PremiumPress_Meta::contact_fields();
		}
		if ( PremiumPress_Profiles::has_section( 'location' ) ) {
			$premiumpress_groups[ __( 'Address', 'premiumpress-directory' ) ] = PremiumPress_Meta::location_fields();
		}
		foreach ( $premiumpress_groups as $premiumpress_legend => $premiumpress_fields ) :
			?>
			<fieldset class="ppd-form__group">
				<legend><?php echo esc_html( $premiumpress_legend ); ?></legend>
				<div class="ppd-form__row">
					<?php foreach ( $premiumpress_fields as $premiumpress_key => $premiumpress_def ) : ?>
						<p class="ppd-form__field">
							<label for="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_key ); ?>"><?php echo esc_html( $premiumpress_def[0] ); ?></label>
							<input type="<?php echo esc_attr( $premiumpress_def[1] ); ?>" id="<?php echo esc_attr( $premiumpress_uid . '-' . $premiumpress_key ); ?>" name="ppd[<?php echo esc_attr( $premiumpress_key ); ?>]" value="<?php echo esc_attr( $premiumpress_meta( $premiumpress_key ) ); ?>" placeholder="<?php echo esc_attr( $premiumpress_def[2] ); ?>">
						</p>
					<?php endforeach; ?>
				</div>
				<?php if ( PremiumPress_Meta::location_fields() === $premiumpress_fields ) : ?>
					<?php echo PremiumPress_Submit::pin_picker( $premiumpress_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in pin_picker(). ?>
				<?php endif; ?>
			</fieldset>
		<?php endforeach; ?>

		<?php if ( PremiumPress_Profiles::has_section( 'hours' ) ) : ?>
			<fieldset class="ppd-form__group">
				<legend><?php esc_html_e( 'Opening hours', 'premiumpress-directory' ); ?></legend>
				<table class="ppd-form__hours">
					<tbody>
						<?php
						$premiumpress_hours = $premiumpress_id ? PremiumPress_Meta::hours( $premiumpress_id ) : array();
						foreach ( PremiumPress_Meta::days() as $premiumpress_day => $premiumpress_label ) :
							$premiumpress_d = $premiumpress_hours[ $premiumpress_day ] ?? array();
							$premiumpress_r = $premiumpress_d['ranges'][0] ?? array(
								'from' => '',
								'to'   => '',
							);
							?>
							<tr>
								<th scope="row"><?php echo esc_html( $premiumpress_label ); ?></th>
								<td><label><input type="checkbox" name="ppd_hours[<?php echo esc_attr( $premiumpress_day ); ?>][open]" value="1" <?php checked( ! empty( $premiumpress_d['open'] ) ); ?>> <?php esc_html_e( 'Open', 'premiumpress-directory' ); ?></label></td>
								<td>
									<?php /* translators: %s: day of the week */ ?>
									<input type="time" name="ppd_hours[<?php echo esc_attr( $premiumpress_day ); ?>][from]" value="<?php echo esc_attr( $premiumpress_r['from'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%s opening time', 'premiumpress-directory' ), $premiumpress_label ) ); ?>">
									&ndash;
									<?php /* translators: %s: day of the week */ ?>
									<input type="time" name="ppd_hours[<?php echo esc_attr( $premiumpress_day ); ?>][to]" value="<?php echo esc_attr( $premiumpress_r['to'] ); ?>" aria-label="<?php echo esc_attr( sprintf( __( '%s closing time', 'premiumpress-directory' ), $premiumpress_label ) ); ?>">
								</td>
								<td><label><input type="checkbox" name="ppd_hours[<?php echo esc_attr( $premiumpress_day ); ?>][h24]" value="1" <?php checked( ! empty( $premiumpress_d['h24'] ) ); ?>> <?php esc_html_e( '24 hours', 'premiumpress-directory' ); ?></label></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</fieldset>
		<?php endif; ?>

		<fieldset class="ppd-form__group">
			<legend><?php esc_html_e( 'Photos', 'premiumpress-directory' ); ?></legend>
			<?php if ( $premiumpress_images ) : ?>
				<div class="ppd-form__thumbs">
					<?php foreach ( $premiumpress_images as $premiumpress_img ) : ?>
						<?php echo wp_get_attachment_image( $premiumpress_img, 'thumbnail' ); ?>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
			<?php $premiumpress_room = PremiumPress_Submit::MAX_IMAGES - count( $premiumpress_images ); ?>
			<?php if ( $premiumpress_room > 0 ) : ?>
				<p class="ppd-form__field">
					<label for="<?php echo esc_attr( $premiumpress_uid ); ?>-images"><?php esc_html_e( 'Add photos', 'premiumpress-directory' ); ?></label>
					<input type="file" id="<?php echo esc_attr( $premiumpress_uid ); ?>-images" name="ppd_images[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple>
					<?php /* translators: %d: how many more photos can be added */ ?>
					<span class="ppd-form__help"><?php echo esc_html( sprintf( _n( 'You can add %d more photo. JPG, PNG, WebP or GIF, up to 5 MB each. The first becomes the main photo.', 'You can add %d more photos. JPG, PNG, WebP or GIF, up to 5 MB each. The first becomes the main photo.', $premiumpress_room, 'premiumpress-directory' ), $premiumpress_room ) ); ?></span>
				</p>
			<?php else : ?>
				<p class="ppd-form__help"><?php esc_html_e( 'You\'ve reached the photo limit.', 'premiumpress-directory' ); ?></p>
			<?php endif; ?>
		</fieldset>

		<?php if ( ! $premiumpress_id && $premiumpress_terms && 'publish' === get_post_status( $premiumpress_terms ) ) : ?>
			<p class="ppd-form__terms">
				<label>
					<input type="checkbox" name="ppd_terms" value="1" required>
					<?php
					printf(
						/* translators: %s: link to the terms page */
						esc_html__( 'I agree to the %s', 'premiumpress-directory' ),
						'<a href="' . esc_url( (string) get_permalink( $premiumpress_terms ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $premiumpress_terms ) ) . '</a>'
					);
					?>
				</label>
			</p>
		<?php endif; ?>

		<p class="ppd-form__actions">
			<button type="submit" class="ppd-button wp-element-button">
				<?php
				if ( $premiumpress_id ) {
					esc_html_e( 'Save changes', 'premiumpress-directory' );
				} else {
					/* translators: %s: item name, e.g. listing */
					echo esc_html( sprintf( __( 'Submit %s', 'premiumpress-directory' ), $premiumpress_one ) );
				}
				?>
			</button>
			<?php if ( '' !== PremiumPress_Pages::url( 'account' ) ) : ?>
				<?php /* translators: %s: plural item name */ ?>
				<a href="<?php echo esc_url( PremiumPress_Pages::url( 'account' ) ); ?>"><?php echo esc_html( sprintf( __( 'Back to my %s', 'premiumpress-directory' ), mb_strtolower( (string) $premiumpress_profile['plural'] ) ) ); ?></a>
			<?php endif; ?>
		</p>
	</form>
</div>
