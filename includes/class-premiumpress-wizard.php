<?php
/**
 * First-run setup: site type (only when there is a choice) → basics → sample
 * content → done. Every step can be skipped, nothing is pre-ticked that sends
 * data anywhere, and nothing is installed. It ends with links to the new
 * directory — the thing people actually want to see.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Wizard {

	const ACTION = 'premiumpress_wizard';
	const DONE   = 'premiumpress_setup_done';

	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public static function url( string $step = '' ): string {
		$url = admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE . '&page=' . PremiumPress_Settings::SETUP );
		return '' !== $step ? add_query_arg( 'step', $step, $url ) : $url;
	}

	/** @return array<int, string> Steps in order; "type" only when there is a choice. */
	private static function steps(): array {
		$steps = array( 'basics', 'content', 'done' );
		if ( count( PremiumPress_Profiles::enabled() ) > 1 ) {
			array_unshift( $steps, 'type' );
		}
		return $steps;
	}

	private static function next( string $step ): string {
		$steps = self::steps();
		$i     = array_search( $step, $steps, true );
		return false !== $i && isset( $steps[ $i + 1 ] ) ? $steps[ $i + 1 ] : 'done';
	}

	public function handle(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'premiumpress-directory' ) );
		}
		check_admin_referer( self::ACTION );
		$step = isset( $_POST['step'] ) ? sanitize_key( wp_unslash( $_POST['step'] ) ) : '';
		$skip = ! empty( $_POST['skip'] );

		if ( ! $skip && 'type' === $step ) {
			PremiumPress_Profiles::set( isset( $_POST['site_type'] ) ? sanitize_key( wp_unslash( $_POST['site_type'] ) ) : '' );
		} elseif ( ! $skip && 'basics' === $step ) {
			$current = PremiumPress_Settings::get();
			$in      = isset( $_POST['ppd'] ) && is_array( $_POST['ppd'] ) ? wp_unslash( $_POST['ppd'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by the settings sanitiser.
			$merged  = array_merge( $current, $in );
			foreach ( array( 'moderate', 'geocode', 'maps', 'emails' ) as $flag ) {
				$merged[ $flag ] = ! empty( $in[ $flag ] );
			}
			update_option( PremiumPress_Settings::OPTION, ( new PremiumPress_Settings() )->sanitize( $merged ) );
		} elseif ( ! $skip && 'content' === $step ) {
			PremiumPress_Sample::import();
		}

		$next = self::next( $step );
		if ( 'done' === $next ) {
			update_option( self::DONE, 1 );
		}
		wp_safe_redirect( self::url( $next ) );
		exit;
	}

	public static function render(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		wp_enqueue_style( 'premiumpress-admin', PREMIUMPRESS_URL . 'assets/css/admin.css', array(), PREMIUMPRESS_VERSION );

		$steps = self::steps();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$step = isset( $_GET['step'] ) ? sanitize_key( wp_unslash( $_GET['step'] ) ) : $steps[0];
		if ( ! in_array( $step, $steps, true ) ) {
			$step = $steps[0];
		}
		$pos = (int) array_search( $step, $steps, true );
		$p   = PremiumPress_Profiles::current();

		echo '<div class="wrap ppd-wizard">';
		echo '<ol class="ppd-wizard__steps" aria-label="' . esc_attr__( 'Setup steps', 'premiumpress-directory' ) . '">';
		$names = array(
			'type'    => __( 'Site type', 'premiumpress-directory' ),
			'basics'  => __( 'Basics', 'premiumpress-directory' ),
			'content' => __( 'Sample content', 'premiumpress-directory' ),
			'done'    => __( 'Ready', 'premiumpress-directory' ),
		);
		foreach ( $steps as $i => $s ) {
			$state = $i < $pos ? 'is-done' : ( $i === $pos ? 'is-current' : '' );
			printf( '<li class="%1$s"%3$s>%2$s</li>', esc_attr( $state ), esc_html( $names[ $s ] ), $i === $pos ? ' aria-current="step"' : '' );
		}
		echo '</ol><div class="ppd-wizard__card">';

		if ( 'done' !== $step ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			wp_nonce_field( self::ACTION );
			echo '<input type="hidden" name="action" value="' . esc_attr( self::ACTION ) . '"><input type="hidden" name="step" value="' . esc_attr( $step ) . '">';
		}

		if ( 'type' === $step ) {
			echo '<h1>' . esc_html__( 'What kind of site are you building?', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'This sets the wording and the fields on each item. You can change it later in Settings.', 'premiumpress-directory' ) . '</p><div class="ppd-types">';
			$all = PremiumPress_Profiles::all();
			foreach ( PremiumPress_Profiles::enabled() as $key ) {
				printf(
					'<button type="submit" name="site_type" value="%1$s" class="ppd-type%4$s"><strong>%2$s</strong><span>%3$s</span></button>',
					esc_attr( $key ),
					esc_html( (string) $all[ $key ]['label'] ),
					esc_html( (string) $all[ $key ]['description'] ),
					PremiumPress_Profiles::current_key() === $key ? ' is-current' : ''
				);
			}
			echo '</div>';
		} elseif ( 'basics' === $step ) {
			$s = PremiumPress_Settings::get();
			echo '<h1>' . esc_html__( 'A few basics', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'Sensible defaults are already set. Change anything you like — it\'s all in Settings later too.', 'premiumpress-directory' ) . '</p>';
			echo '<table class="form-table" role="presentation"><tbody>';
			printf(
				'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="ppd[moderate]" value="1" %2$s> %3$s</label></td></tr>',
				esc_html__( 'Approve new items', 'premiumpress-directory' ),
				checked( $s['moderate'], true, false ),
				esc_html__( 'Check items people submit before they go live (recommended)', 'premiumpress-directory' )
			);
			printf(
				'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="ppd[emails]" value="1" %2$s> %3$s</label></td></tr>',
				esc_html__( 'Email notifications', 'premiumpress-directory' ),
				checked( $s['emails'], true, false ),
				esc_html__( 'Tell me about new submissions, and tell owners when theirs is approved or expiring', 'premiumpress-directory' )
			);
			printf(
				'<tr><th scope="row"><label for="ppd-w-duration">%1$s</label></th><td><input type="number" id="ppd-w-duration" name="ppd[duration]" value="%2$d" min="0" max="3650" class="small-text"> %3$s <p class="description">%4$s</p></td></tr>',
				esc_html__( 'Items stay live for', 'premiumpress-directory' ),
				(int) $s['duration'],
				esc_html__( 'days', 'premiumpress-directory' ),
				esc_html__( '0 = forever.', 'premiumpress-directory' )
			);
			if ( PremiumPress_Profiles::has_section( 'location' ) ) {
				printf(
					'<tr><th scope="row"><label for="ppd-w-units">%1$s</label></th><td><select id="ppd-w-units" name="ppd[units]"><option value="mi" %2$s>%3$s</option><option value="km" %4$s>%5$s</option></select></td></tr>',
					esc_html__( 'Distances in', 'premiumpress-directory' ),
					selected( $s['units'], 'mi', false ),
					esc_html__( 'Miles', 'premiumpress-directory' ),
					selected( $s['units'], 'km', false ),
					esc_html__( 'Kilometres', 'premiumpress-directory' )
				);
				printf(
					'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="ppd[maps]" value="1" %2$s> %3$s</label><p class="description">%4$s</p></td></tr>',
					esc_html__( 'Maps', 'premiumpress-directory' ),
					checked( $s['maps'], true, false ),
					esc_html__( 'Show maps', 'premiumpress-directory' ),
					esc_html__( 'Map images are loaded from OpenStreetMap\'s servers, which see the visitor\'s IP address. Off unless you tick it.', 'premiumpress-directory' )
				);
				printf(
					'<tr><th scope="row">%1$s</th><td><label><input type="checkbox" name="ppd[geocode]" value="1" %2$s> %3$s</label><p class="description">%4$s</p></td></tr>',
					esc_html__( 'Address lookup', 'premiumpress-directory' ),
					checked( $s['geocode'], true, false ),
					esc_html__( 'Find map positions from addresses automatically', 'premiumpress-directory' ),
					esc_html__( 'Uses OpenStreetMap\'s free Nominatim service, which receives the address. Off unless you tick it.', 'premiumpress-directory' )
				);
			}
			echo '</tbody></table>';
		} elseif ( 'content' === $step ) {
			/* translators: %s: plural item name, e.g. listings */
			echo '<h1>' . esc_html( sprintf( __( 'Add some sample %s?', 'premiumpress-directory' ), mb_strtolower( (string) $p['plural'] ) ) ) . '</h1>';
			$n = count( PremiumPress_Sample::items() );
			if ( PremiumPress_Sample::has_sample() ) {
				echo '<p class="ppd-lead">' . esc_html__( 'Sample content is already installed.', 'premiumpress-directory' ) . '</p>';
			} elseif ( $n ) {
				/* translators: %d: number of sample items */
				echo '<p class="ppd-lead">' . esc_html( sprintf( _n( 'See how everything looks with %d example, complete with photo, map position, opening hours and details.', 'See how everything looks with %d examples, complete with photos, map positions, opening hours and details.', $n, 'premiumpress-directory' ), $n ) ) . '</p>';
				echo '<p>' . esc_html__( 'They\'re marked as samples, and Settings has a button that removes them all in one go.', 'premiumpress-directory' ) . '</p>';
			} else {
				echo '<p class="ppd-lead">' . esc_html__( 'There is no sample content for this site type yet.', 'premiumpress-directory' ) . '</p>';
			}
			echo '<p>' . esc_html__( 'These pages are ready for you:', 'premiumpress-directory' ) . '</p><ul class="ppd-wizard__pages">';
			foreach ( PremiumPress_Pages::defs() as $key => $def ) {
				$url = PremiumPress_Pages::url( $key );
				echo '<li>' . ( '' !== $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $def['title'] ) . '</a>' : esc_html( $def['title'] ) . ' &mdash; ' . esc_html__( 'missing (recreate it in Settings)', 'premiumpress-directory' ) ) . '</li>';
			}
			echo '</ul>';
		} else {
			$dir = PremiumPress_Pages::url( 'directory' );
			echo '<h1>' . esc_html__( 'You\'re all set', 'premiumpress-directory' ) . '</h1>';
			/* translators: %s: plural item name */
			echo '<p class="ppd-lead">' . esc_html( sprintf( __( 'Your %s are ready. Here\'s where to go next:', 'premiumpress-directory' ), mb_strtolower( (string) $p['plural'] ) ) ) . '</p><p class="ppd-wizard__next">';
			if ( '' !== $dir ) {
				echo '<a class="button button-primary button-hero" href="' . esc_url( $dir ) . '">' . esc_html__( 'View your directory', 'premiumpress-directory' ) . '</a> ';
			}
			/* translators: %s: singular item name */
			echo '<a class="button button-hero" href="' . esc_url( admin_url( 'post-new.php?post_type=' . PremiumPress_Post_Types::TYPE ) ) . '">' . esc_html( sprintf( __( 'Add your first %s', 'premiumpress-directory' ), mb_strtolower( (string) $p['singular'] ) ) ) . '</a> ';
			echo '<a class="button button-hero" href="' . esc_url( admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE . '&page=' . PremiumPress_Settings::PAGE ) ) . '">' . esc_html__( 'Settings', 'premiumpress-directory' ) . '</a></p>';
			/* translators: %s: theme name, e.g. Directory theme */
			echo '<p class="ppd-wizard__upsell">' . esc_html( sprintf( __( 'Want ready-made designs, paid listings and payments? The PremiumPress %s uses the same data, so you can switch any time.', 'premiumpress-directory' ), (string) $p['theme_name'] ) ) . ' <a href="' . esc_url( PremiumPress_Profiles::theme_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Take a look', 'premiumpress-directory' ) . '</a></p>';
		}

		if ( 'done' !== $step ) {
			echo '<p class="ppd-wizard__actions">';
			if ( 'type' !== $step ) {
				$label = 'content' === $step && ! PremiumPress_Sample::has_sample() && count( PremiumPress_Sample::items() ) ? __( 'Add sample content', 'premiumpress-directory' ) : __( 'Continue', 'premiumpress-directory' );
				echo '<button type="submit" class="button button-primary button-large">' . esc_html( $label ) . '</button> ';
			}
			echo '<button type="submit" name="skip" value="1" class="button-link">' . esc_html( 'content' === $step ? __( 'Skip', 'premiumpress-directory' ) : __( 'Skip this step', 'premiumpress-directory' ) ) . '</button>';
			echo '</p></form>';
		}
		echo '</div>';
		if ( 'done' !== $step ) {
			echo '<p class="ppd-wizard__exit"><a href="' . esc_url( admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE ) ) . '">' . esc_html__( 'Exit setup', 'premiumpress-directory' ) . '</a></p>';
		}
		echo '</div>';
	}
}
