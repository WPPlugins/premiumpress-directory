<?php
/**
 * First-run setup: site type (only when there is a choice) → what it is about →
 * where → basics → sample content → homepage → done. Every step can be skipped, nothing is pre-ticked that sends
 * data anywhere, and nothing is installed. It ends with links to the new
 * directory — the thing people actually want to see.
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PremiumPress_Wizard {

	const ACTION = 'premiumpress_wizard';
	const DONE   = 'premiumpress_setup_done';
	/** Set once the homepage question has been answered (yes or no), so it stops being a to-do. */
	const HOME   = 'premiumpress_home_answered';

	/** The niche answer, the town answer and the categories the niche step made. */
	const NICHE       = 'premiumpress_niche';
	const PLACE       = 'premiumpress_home_place';
	const NICHE_TERMS = 'premiumpress_niche_terms';

	/**
	 * The Directory theme's niches (its design groups), each with categories taken
	 * from the theme's own sample listings. "general" is the one the sample
	 * listings belong to.
	 *
	 * @return array<string, array{label:string, text:string, cats:array<int, string>}>
	 */
	public static function niches(): array {
		return array(
			'general'      => array(
				'label' => __( 'Local businesses', 'premiumpress-directory' ),
				'text'  => __( 'A classic directory of shops, services and trades in one area.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Bakeries', 'premiumpress-directory' ), __( 'Barbers', 'premiumpress-directory' ), __( 'Bookshops', 'premiumpress-directory' ), __( 'Cafés', 'premiumpress-directory' ), __( 'Dentists', 'premiumpress-directory' ), __( 'Electricians', 'premiumpress-directory' ), __( 'Fitness', 'premiumpress-directory' ), __( 'Florists', 'premiumpress-directory' ), __( 'Garages', 'premiumpress-directory' ), __( 'Plumbers', 'premiumpress-directory' ) ),
			),
			'cityguide'    => array(
				'label' => __( 'City guide', 'premiumpress-directory' ),
				'text'  => __( 'Places to eat, drink, stay and go out in a town or city.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Bars', 'premiumpress-directory' ), __( 'Cafés', 'premiumpress-directory' ), __( 'Restaurants', 'premiumpress-directory' ), __( 'Hotels', 'premiumpress-directory' ), __( 'Galleries', 'premiumpress-directory' ), __( 'Cinemas', 'premiumpress-directory' ), __( 'Live music', 'premiumpress-directory' ), __( 'Markets', 'premiumpress-directory' ), __( 'Shops', 'premiumpress-directory' ) ),
			),
			'localfood'    => array(
				'label' => __( 'Food and drink', 'premiumpress-directory' ),
				'text'  => __( 'Restaurants, takeaways, cafés and bakeries.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Restaurants', 'premiumpress-directory' ), __( 'Takeaways', 'premiumpress-directory' ), __( 'Pizza', 'premiumpress-directory' ), __( 'Cafés', 'premiumpress-directory' ), __( 'Bakeries', 'premiumpress-directory' ), __( 'Pubs', 'premiumpress-directory' ), __( 'Bars', 'premiumpress-directory' ), __( 'Vegan and vegetarian', 'premiumpress-directory' ) ),
			),
			'trades'       => array(
				'label' => __( 'Tradespeople', 'premiumpress-directory' ),
				'text'  => __( 'Builders, electricians, plumbers and other trades.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Builders', 'premiumpress-directory' ), __( 'Electricians', 'premiumpress-directory' ), __( 'Plumbers', 'premiumpress-directory' ), __( 'Roofers', 'premiumpress-directory' ), __( 'Carpenters', 'premiumpress-directory' ), __( 'Decorators', 'premiumpress-directory' ), __( 'Plasterers', 'premiumpress-directory' ), __( 'Heating engineers', 'premiumpress-directory' ), __( 'Locksmiths', 'premiumpress-directory' ), __( 'Tilers', 'premiumpress-directory' ) ),
			),
			'homegarden'   => array(
				'label' => __( 'Home and garden', 'premiumpress-directory' ),
				'text'  => __( 'Cleaners, gardeners, removals and home improvement.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Cleaners', 'premiumpress-directory' ), __( 'Gardeners', 'premiumpress-directory' ), __( 'Landscapers', 'premiumpress-directory' ), __( 'Handymen', 'premiumpress-directory' ), __( 'Removals', 'premiumpress-directory' ), __( 'Interior designers', 'premiumpress-directory' ), __( 'Pest control', 'premiumpress-directory' ), __( 'Tree surgeons', 'premiumpress-directory' ) ),
			),
			'health'       => array(
				'label' => __( 'Healthcare', 'premiumpress-directory' ),
				'text'  => __( 'Doctors, dentists, therapists and clinics.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Dentists', 'premiumpress-directory' ), __( 'Doctors', 'premiumpress-directory' ), __( 'Opticians', 'premiumpress-directory' ), __( 'Physiotherapists', 'premiumpress-directory' ), __( 'Chiropractors', 'premiumpress-directory' ), __( 'Osteopaths', 'premiumpress-directory' ), __( 'Counsellors', 'premiumpress-directory' ), __( 'Podiatrists', 'premiumpress-directory' ) ),
			),
			'beauty'       => array(
				'label' => __( 'Beauty and wellness', 'premiumpress-directory' ),
				'text'  => __( 'Salons, barbers, spas and clinics.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Hair salons', 'premiumpress-directory' ), __( 'Barbers', 'premiumpress-directory' ), __( 'Beauty salons', 'premiumpress-directory' ), __( 'Nail bars', 'premiumpress-directory' ), __( 'Brows and lashes', 'premiumpress-directory' ), __( 'Spas', 'premiumpress-directory' ), __( 'Aesthetics clinics', 'premiumpress-directory' ), __( 'Wellness clinics', 'premiumpress-directory' ) ),
			),
			'auto'         => array(
				'label' => __( 'Automotive', 'premiumpress-directory' ),
				'text'  => __( 'Garages, MOT centres, tyres and car services.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Garages', 'premiumpress-directory' ), __( 'MOT centres', 'premiumpress-directory' ), __( 'Tyre shops', 'premiumpress-directory' ), __( 'Mobile mechanics', 'premiumpress-directory' ), __( 'Bodywork and paint', 'premiumpress-directory' ), __( 'Valeting', 'premiumpress-directory' ), __( 'Car dealers', 'premiumpress-directory' ), __( 'Car hire', 'premiumpress-directory' ) ),
			),
			'prof'         => array(
				'label' => __( 'Professional services', 'premiumpress-directory' ),
				'text'  => __( 'Accountants, architects, agencies and consultants.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Accountants', 'premiumpress-directory' ), __( 'Architects', 'premiumpress-directory' ), __( 'Consultants', 'premiumpress-directory' ), __( 'Marketing agencies', 'premiumpress-directory' ), __( 'Designers', 'premiumpress-directory' ), __( 'Photographers', 'premiumpress-directory' ), __( 'Recruiters', 'premiumpress-directory' ), __( 'Translators', 'premiumpress-directory' ) ),
			),
			'legal'        => array(
				'label' => __( 'Legal and financial', 'premiumpress-directory' ),
				'text'  => __( 'Solicitors, financial advisers and accountants.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Solicitors', 'premiumpress-directory' ), __( 'Family lawyers', 'premiumpress-directory' ), __( 'Conveyancers', 'premiumpress-directory' ), __( 'Immigration lawyers', 'premiumpress-directory' ), __( 'Accountants', 'premiumpress-directory' ), __( 'Financial advisers', 'premiumpress-directory' ), __( 'Mortgage brokers', 'premiumpress-directory' ), __( 'Tax advisers', 'premiumpress-directory' ) ),
			),
			'sports'       => array(
				'label' => __( 'Sports coaches', 'premiumpress-directory' ),
				'text'  => __( 'Coaches, clubs and classes for every sport.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Football', 'premiumpress-directory' ), __( 'Tennis', 'premiumpress-directory' ), __( 'Swimming', 'premiumpress-directory' ), __( 'Running', 'premiumpress-directory' ), __( 'Golf', 'premiumpress-directory' ), __( 'Boxing', 'premiumpress-directory' ), __( 'Gymnastics', 'premiumpress-directory' ), __( 'Strength and conditioning', 'premiumpress-directory' ) ),
			),
			'coaches'      => array(
				'label' => __( 'Life and career coaches', 'premiumpress-directory' ),
				'text'  => __( 'Public speaking, relationship and other coaches.', 'premiumpress-directory' ),
				'cats'  => array( __( 'Public speaking coaches', 'premiumpress-directory' ), __( 'Presentation coaches', 'premiumpress-directory' ), __( 'Voice coaches', 'premiumpress-directory' ), __( 'Relationship coaches', 'premiumpress-directory' ), __( 'Dating coaches', 'premiumpress-directory' ), __( 'Career coaches', 'premiumpress-directory' ) ),
			),
		);
	}

	/** True when the niche step applies (the business directory site type). */
	private static function has_niches(): bool {
		return 'directory' === PremiumPress_Profiles::current_key();
	}

	/** The town chosen in setup, as a Location term id (0 when none or since deleted). */
	public static function home_place(): int {
		$id = (int) get_option( self::PLACE, 0 );
		return $id && get_term( $id, PremiumPress_Post_Types::TAX_LOCATION ) instanceof WP_Term ? $id : 0;
	}

	/**
	 * Set up the categories for a niche. Categories this step made earlier and
	 * nobody has used yet are removed first, so changing your mind leaves no clutter.
	 */
	private static function apply_niche( string $key ): void {
		$all = self::niches();
		if ( ! isset( $all[ $key ] ) ) {
			return;
		}
		$made = get_option( self::NICHE_TERMS, array() );
		foreach ( is_array( $made ) ? $made : array() as $id ) {
			$t = get_term( (int) $id, PremiumPress_Post_Types::TAX_CATEGORY );
			if ( $t instanceof WP_Term && 0 === (int) $t->count ) {
				wp_delete_term( (int) $id, PremiumPress_Post_Types::TAX_CATEGORY );
			}
		}
		$new = array();
		foreach ( $all[ $key ]['cats'] as $name ) {
			if ( term_exists( $name, PremiumPress_Post_Types::TAX_CATEGORY ) ) {
				continue;
			}
			$r = wp_insert_term( $name, PremiumPress_Post_Types::TAX_CATEGORY );
			if ( ! is_wp_error( $r ) ) {
				$new[] = (int) $r['term_id'];
			}
		}
		update_option( self::NICHE, $key, false );
		update_option( self::NICHE_TERMS, $new, false );
	}

	/** Save the town as a Location (reusing one with the same name). */
	private static function apply_place( string $name ): void {
		$name = trim( $name );
		if ( '' === $name ) {
			return;
		}
		$found = term_exists( $name, PremiumPress_Post_Types::TAX_LOCATION );
		$id    = $found ? (int) ( is_array( $found ) ? $found['term_id'] : $found ) : 0;
		if ( ! $id ) {
			$r  = wp_insert_term( $name, PremiumPress_Post_Types::TAX_LOCATION );
			$id = is_wp_error( $r ) ? 0 : (int) $r['term_id'];
		}
		if ( $id ) {
			update_option( self::PLACE, $id, false );
		}
	}

	public function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
	}

	public static function url( string $step = '' ): string {
		$url = admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE . '&page=' . PremiumPress_Settings::SETUP );
		return '' !== $step ? add_query_arg( 'step', $step, $url ) : $url;
	}

	/** @return array<int, string> Steps in order; "type" only when there is a choice. */
	private static function steps(): array {
		$steps = array( 'basics', 'content', 'home', 'design', 'done' );
		if ( PremiumPress_Profiles::has_section( 'location' ) ) {
			array_unshift( $steps, 'place' );
		}
		if ( self::has_niches() ) {
			array_unshift( $steps, 'niche' );
		}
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
		} elseif ( ! $skip && 'niche' === $step ) {
			self::apply_niche( isset( $_POST['niche'] ) ? sanitize_key( wp_unslash( $_POST['niche'] ) ) : '' );
		} elseif ( ! $skip && 'place' === $step ) {
			self::apply_place( isset( $_POST['place'] ) ? sanitize_text_field( wp_unslash( $_POST['place'] ) ) : '' );
		} elseif ( ! $skip && 'basics' === $step ) {
			$current = PremiumPress_Settings::get();
			$in      = isset( $_POST['ppd'] ) && is_array( $_POST['ppd'] ) ? wp_unslash( $_POST['ppd'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned by the settings sanitiser.
			$merged  = array_merge( $current, $in );
			foreach ( array( 'moderate', 'geocode', 'maps', 'emails' ) as $flag ) {
				$merged[ $flag ] = ! empty( $in[ $flag ] );
			}
			update_option( PremiumPress_Settings::OPTION, ( new PremiumPress_Settings() )->sanitize( $merged ) );
		} elseif ( 'content' === $step && ! empty( $_POST['remove_samples'] ) ) {
			PremiumPress_Sample::remove();
		} elseif ( ! $skip && 'content' === $step && self::samples_fit() && ! PremiumPress_Sample::has_sample() ) {
			PremiumPress_Sample::import();
		} elseif ( ! $skip && 'design' === $step && isset( $_POST['design'] ) ) {
			PremiumPress_Design::set( sanitize_key( wp_unslash( $_POST['design'] ) ) );
		} elseif ( 'home' === $step ) {
			if ( ! $skip ) {
				self::use_as_homepage();
			}
			update_option( self::HOME, $skip ? 'no' : 'yes', false );
		}

		$next = self::next( $step );
		if ( 'done' === $next ) {
			update_option( self::DONE, 1 );
		}
		wp_safe_redirect( self::url( $next ) );
		exit;
	}

	/** The sample listings are general local businesses: offer them only for that niche (or no niche chosen). */
	private static function samples_fit(): bool {
		$n = (string) get_option( self::NICHE, '' );
		return ! self::has_niches() || '' === $n || 'general' === $n || 'cityguide' === $n;
	}

	/** Where to change the site menu: the Site Editor's Navigation on block themes, Menus otherwise. */
	public static function menu_url(): string {
		return wp_is_block_theme() ? admin_url( 'site-editor.php?p=%2Fnavigation' ) : admin_url( 'nav-menus.php' );
	}

	/** The finish screen's plain next steps, each with where to do it. */
	private static function next_steps(): void {
		$p      = PremiumPress_Profiles::current();
		$submit = PremiumPress_Pages::url( 'submit' );
		$items  = array();
		if ( '' !== $submit ) {
			/* translators: %s: plural item name, lowercase */
			$text    = sprintf( __( 'Invite people to add their own %s. Send them this link:', 'premiumpress-directory' ), mb_strtolower( (string) $p['plural'] ) );
			$items[] = '<li><span>' . esc_html( $text ) . '</span><span class="ppd-wizard__copy"><input type="text" readonly value="' . esc_attr( $submit ) . '" aria-label="' . esc_attr__( 'Link to the add page', 'premiumpress-directory' ) . '" data-ppd-copy-src><button type="button" class="ppd-a-btn ppd-a-btn--sm" data-ppd-copy data-done="' . esc_attr__( 'Copied', 'premiumpress-directory' ) . '">' . esc_html__( 'Copy', 'premiumpress-directory' ) . '</button></span></li>';
		}
		if ( ! get_option( 'users_can_register' ) ) {
			$items[] = '<li><span>' . esc_html__( 'Visitors can\'t create an account yet, so they can\'t add anything. Tick "Anyone can register" in WordPress\'s General settings.', 'premiumpress-directory' ) . '</span><a class="ppd-a-btn ppd-a-btn--sm" href="' . esc_url( admin_url( 'options-general.php' ) ) . '">' . esc_html__( 'Open General settings', 'premiumpress-directory' ) . '</a></li>';
		}
		$items[] = '<li><span>' . esc_html__( 'Your directory pages are in your site menu. Rename or reorder them there.', 'premiumpress-directory' ) . '</span><a class="ppd-a-btn ppd-a-btn--sm" href="' . esc_url( self::menu_url() ) . '">' . esc_html__( 'Edit the menu', 'premiumpress-directory' ) . '</a></li>';
		if ( PremiumPress_Profiles::has_section( 'location' ) && empty( PremiumPress_Settings::get()['maps'] ) ) {
			$items[] = '<li><span>' . esc_html__( 'Show maps on listings and search results.', 'premiumpress-directory' ) . '</span><a class="ppd-a-btn ppd-a-btn--sm" href="' . esc_url( PremiumPress_Settings::section_url( 'maps' ) ) . '">' . esc_html__( 'Turn on maps', 'premiumpress-directory' ) . '</a></li>';
		}
		echo '<h2 class="ppd-wizard__h2">' . esc_html__( 'Next steps', 'premiumpress-directory' ) . '</h2><ul class="ppd-wizard__todo">' . wp_kses( implode( '', $items ), self::todo_allowed() ) . '</ul>';
	}

	/** @return array<string, array<string, bool>> */
	private static function todo_allowed(): array {
		return array(
			'li'     => array(),
			'span'   => array( 'class' => true ),
			'a'      => array(
				'class' => true,
				'href'  => true,
			),
			'input'  => array(
				'type'             => true,
				'readonly'         => true,
				'value'            => true,
				'aria-label'       => true,
				'data-ppd-copy-src' => true,
			),
			'button' => array(
				'type'          => true,
				'class'         => true,
				'data-ppd-copy' => true,
				'data-done'     => true,
			),
		);
	}

	/** True when the Directory page is the site's front page. */
	public static function is_homepage(): bool {
		$dir = PremiumPress_Pages::id( 'directory' );
		return $dir && 'page' === get_option( 'show_on_front' ) && (int) get_option( 'page_on_front' ) === $dir;
	}

	/**
	 * Show the Directory page as the front page (WordPress's own Settings ▸ Reading
	 * choice), with a short welcome line above the search the first time.
	 */
	private static function use_as_homepage(): void {
		$dir = PremiumPress_Pages::id( 'directory' );
		if ( ! $dir ) {
			return;
		}
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $dir );
		$content = (string) get_post_field( 'post_content', $dir );
		if ( false === strpos( $content, 'wp:paragraph' ) ) {
			$p = PremiumPress_Profiles::current();
			$where = self::home_place() ? get_term( self::home_place(), PremiumPress_Post_Types::TAX_LOCATION ) : null;
			if ( $where instanceof WP_Term ) {
				/* translators: 1: site name, 2: plural item name, lowercase, 3: town */
				$text = sprintf( __( 'Welcome to %1$s. Find %2$s in %3$s by name, category or place.', 'premiumpress-directory' ), get_bloginfo( 'name' ), mb_strtolower( (string) $p['plural'] ), $where->name );
			} else {
				/* translators: 1: site name, 2: plural item name, lowercase */
				$text = sprintf( __( 'Welcome to %1$s. Find %2$s by name, category or place.', 'premiumpress-directory' ), get_bloginfo( 'name' ), mb_strtolower( (string) $p['plural'] ) );
			}
			wp_update_post(
				array(
					'ID'           => $dir,
					'post_content' => '<!-- wp:paragraph -->' . "\n" . '<p>' . esc_html( $text ) . '</p>' . "\n" . '<!-- /wp:paragraph -->' . "\n\n" . $content,
				)
			);
		}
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

		PremiumPress_Admin_UI::open( 'settings', __( 'Set up your site', 'premiumpress-directory' ), __( 'A few plain questions, then your directory is ready.', 'premiumpress-directory' ) );
		echo '<div class="ppd-wizard">';
		/* translators: 1: step number, 2: number of steps */
		echo '<ol class="ppd-wizard__steps" data-title="' . esc_attr( sprintf( __( 'Your setup · %1$d of %2$d', 'premiumpress-directory' ), $pos, count( $steps ) - 1 ) ) . '" aria-label="' . esc_attr__( 'Setup steps', 'premiumpress-directory' ) . '">';
		$names = array(
			'type'    => __( 'Site type', 'premiumpress-directory' ),
			'niche'   => __( 'What it is about', 'premiumpress-directory' ),
			'place'   => __( 'Where', 'premiumpress-directory' ),
			'basics'  => __( 'Basics', 'premiumpress-directory' ),
			'content' => __( 'Sample content', 'premiumpress-directory' ),
			'home'    => __( 'Homepage', 'premiumpress-directory' ),
			'design'  => __( 'Design', 'premiumpress-directory' ),
			'done'    => __( 'Ready', 'premiumpress-directory' ),
		);
		foreach ( $steps as $i => $s ) {
			$state = $i < $pos ? 'is-done' : ( $i === $pos ? 'is-current' : '' );
			// Every step can be opened directly; nothing is lost, each step saves on its own.
			printf( '<li class="%1$s"><a href="%4$s"%3$s>%2$s</a></li>', esc_attr( $state ), esc_html( $names[ $s ] ), $i === $pos ? ' aria-current="step"' : '', esc_url( self::url( $s ) ) );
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
		} elseif ( 'niche' === $step ) {
			$now = (string) get_option( self::NICHE, '' );
			echo '<h1>' . esc_html__( 'What is your directory about?', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'Pick the closest one and we\'ll add its categories for you. You can rename, add or remove categories any time.', 'premiumpress-directory' ) . '</p><div class="ppd-types">';
			foreach ( self::niches() as $key => $n ) {
				printf(
					'<button type="submit" name="niche" value="%1$s" class="ppd-type ppd-type--niche%4$s"><img class="ppd-type__icon" src="%6$s" alt="" width="56" height="56" loading="lazy"><strong>%2$s</strong><span>%3$s</span><small>%5$s</small></button>',
					esc_attr( $key ),
					esc_html( $n['label'] ),
					esc_html( $n['text'] ),
					$now === $key ? ' is-current' : '',
					esc_html( implode( ', ', array_slice( $n['cats'], 0, 4 ) ) . '…' ),
					esc_url( PREMIUMPRESS_URL . 'assets/niches/' . $key . '.webp' )
				);
			}
			echo '</div>';
		} elseif ( 'place' === $step ) {
			$place = self::home_place();
			$term  = $place ? get_term( $place, PremiumPress_Post_Types::TAX_LOCATION ) : null;
			echo '<h1>' . esc_html__( 'Where is your directory?', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'The town, city or area it covers. It becomes the first location, and new listings start there.', 'premiumpress-directory' ) . '</p>';
			printf(
				'<p><label for="ppd-w-place" class="screen-reader-text">%1$s</label><input type="text" id="ppd-w-place" name="place" class="regular-text" value="%2$s" placeholder="%3$s" maxlength="100" autocomplete="address-level2"></p>',
				esc_html__( 'Town, city or area', 'premiumpress-directory' ),
				esc_attr( $term instanceof WP_Term ? $term->name : '' ),
				esc_attr__( 'For example Bristol or Austin', 'premiumpress-directory' )
			);
			echo '<p>' . esc_html__( 'Covering more than one place? Add the others later under Taxonomies, Locations.', 'premiumpress-directory' ) . '</p>';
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
			$many = mb_strtolower( (string) $p['plural'] );
			$n    = count( PremiumPress_Sample::items() );
			if ( PremiumPress_Sample::has_sample() ) {
				$have = get_posts(
					array(
						'post_type'      => PremiumPress_Post_Types::TYPE,
						'post_status'    => 'any',
						'posts_per_page' => 50,
						'meta_key'       => PremiumPress_Sample::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- admin only, small.
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				);
				/* translators: %d: number of sample listings */
				echo '<h1>' . esc_html( sprintf( _n( 'You have %d sample listing', 'You have %d sample listings', count( $have ), 'premiumpress-directory' ), count( $have ) ) ) . '</h1>';
				echo '<p class="ppd-lead">' . esc_html__( 'They were added so you can see how your directory looks. Keep them for now, or remove them if you\'re ready to add your own.', 'premiumpress-directory' ) . '</p>';
				echo '<ul class="ppd-wizard__names">';
				foreach ( $have as $sp ) {
					echo '<li>' . esc_html( get_the_title( $sp ) ) . '</li>';
				}
				echo '</ul><p class="ppd-wizard__hint">' . esc_html__( 'You can also remove them later under Design, Directory pages. Your own listings are never touched.', 'premiumpress-directory' ) . '</p>';
			} elseif ( $n && self::samples_fit() ) {
				/* translators: %s: plural item name, lowercase */
				echo '<h1>' . esc_html( sprintf( __( 'Add some sample %s?', 'premiumpress-directory' ), $many ) ) . '</h1>';
				/* translators: %d: number of sample items */
				echo '<p class="ppd-lead">' . esc_html( sprintf( _n( 'See how everything looks with %d example, complete with photo, map position, opening hours and details.', 'See how everything looks with %d examples, complete with photos, map positions, opening hours and details.', $n, 'premiumpress-directory' ), $n ) ) . '</p>';
				echo '<p class="ppd-wizard__hint">' . esc_html__( 'They\'re marked as samples, so you can remove them all in one go later, under Design, Directory pages.', 'premiumpress-directory' ) . '</p>';
			} else {
				/* translators: %s: plural item name, lowercase */
				echo '<h1>' . esc_html( sprintf( __( 'Sample %s', 'premiumpress-directory' ), $many ) ) . '</h1>';
				echo '<p class="ppd-lead">' . esc_html__( 'There are no sample listings for this kind of directory yet. Your categories are ready, so the quickest way to see how it looks is to add your first listing.', 'premiumpress-directory' ) . '</p>';
			}
		} elseif ( 'design' === $step ) {
			echo '<h1>' . esc_html__( 'How should your directory look?', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'Click the one you want. Only your directory pages change, and you can switch any time under Design.', 'premiumpress-directory' ) . '</p>';
			PremiumPress_Design::cards( 'design' );
		} elseif ( 'home' === $step ) {
			$dir = PremiumPress_Pages::id( 'directory' );
			echo '<h1>' . esc_html__( 'Make the directory your homepage?', 'premiumpress-directory' ) . '</h1>';
			if ( ! $dir ) {
				echo '<p class="ppd-lead">' . esc_html__( 'The Directory page is missing, so there is nothing to show yet. You can recreate it under Design, Directory pages.', 'premiumpress-directory' ) . '</p>';
			} elseif ( self::is_homepage() ) {
				echo '<p class="ppd-lead">' . esc_html__( 'Your directory is already your homepage, so visitors see the search and the cards as soon as they arrive.', 'premiumpress-directory' ) . '</p>';
			} else {
				$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
				$now   = $front ? sprintf( /* translators: %s: page title */ __( 'Right now visitors land on your "%s" page.', 'premiumpress-directory' ), get_the_title( $front ) ) : __( 'Right now visitors land on your latest blog posts.', 'premiumpress-directory' );
				echo '<p class="ppd-lead">' . esc_html( $now . ' ' . __( 'Show your directory there instead, with its search and cards, so people can start looking straight away.', 'premiumpress-directory' ) ) . '</p>';
				echo '<p>' . esc_html__( 'You can change this any time in WordPress under Settings, Reading.', 'premiumpress-directory' ) . '</p>';
			}
		} else {
			$dir = PremiumPress_Pages::url( 'directory' );
			echo '<h1>' . esc_html__( 'Your directory is ready', 'premiumpress-directory' ) . '</h1>';
			echo '<p class="ppd-lead">' . esc_html__( 'Have a look at it, or add your first listing. Anything still to do is listed on your Overview page.', 'premiumpress-directory' ) . '</p><p class="ppd-wizard__next">';
			if ( '' !== $dir ) {
				echo '<a class="button button-primary button-hero" href="' . esc_url( $dir ) . '">' . esc_html__( 'View your directory', 'premiumpress-directory' ) . '</a> ';
			}
			/* translators: %s: singular item name */
			echo '<a class="button button-hero" href="' . esc_url( PremiumPress_Admin_Editor::url( 0, array( 'new' => 1 ) ) ) . '">' . esc_html( sprintf( __( 'Add your first %s', 'premiumpress-directory' ), mb_strtolower( (string) $p['singular'] ) ) ) . '</a> ';
			echo '<a class="button button-hero" href="' . esc_url( admin_url( 'edit.php?post_type=' . PremiumPress_Post_Types::TYPE . '&page=' . PremiumPress_Settings::PAGE ) ) . '">' . esc_html__( 'Settings', 'premiumpress-directory' ) . '</a></p>';
			self::next_steps();
			/* translators: %s: theme name, e.g. Directory theme */
			echo '<p class="ppd-wizard__upsell">' . esc_html( sprintf( __( 'Want ready-made designs, paid listings and payments? The PremiumPress %s uses the same data, so you can switch any time.', 'premiumpress-directory' ), (string) $p['theme_name'] ) ) . ' <a href="' . esc_url( PremiumPress_Profiles::theme_url() ) . '" target="_blank" rel="noopener">' . esc_html__( 'Take a look', 'premiumpress-directory' ) . '</a></p>';
		}

		if ( 'done' !== $step ) {
			echo '<p class="ppd-wizard__actions">';
			if ( 'home' === $step && PremiumPress_Pages::id( 'directory' ) && ! self::is_homepage() ) {
				echo '<button type="submit" class="button button-primary button-large">' . esc_html__( 'Yes, make it my homepage', 'premiumpress-directory' ) . '</button> ';
				echo '<button type="submit" name="skip" value="1" class="button-link">' . esc_html__( 'No, keep my homepage', 'premiumpress-directory' ) . '</button>';
			} elseif ( 'home' === $step ) {
				echo '<button type="submit" name="skip" value="1" class="button button-primary button-large">' . esc_html__( 'Continue', 'premiumpress-directory' ) . '</button>';
			} elseif ( 'content' === $step && PremiumPress_Sample::has_sample() ) {
				echo '<button type="submit" name="skip" value="1" class="button button-primary button-large">' . esc_html__( 'Keep them and continue', 'premiumpress-directory' ) . '</button> ';
				echo '<button type="submit" name="remove_samples" value="1" class="button-link">' . esc_html__( 'Remove them', 'premiumpress-directory' ) . '</button>';
			} elseif ( 'content' === $step && count( PremiumPress_Sample::items() ) && self::samples_fit() ) {
				/* translators: %d: number of sample listings */
				echo '<button type="submit" class="button button-primary button-large">' . esc_html( sprintf( __( 'Add %d sample listings', 'premiumpress-directory' ), count( PremiumPress_Sample::items() ) ) ) . '</button> ';
				echo '<button type="submit" name="skip" value="1" class="button-link">' . esc_html__( 'No thanks', 'premiumpress-directory' ) . '</button>';
			} elseif ( 'content' === $step ) {
				echo '<button type="submit" name="skip" value="1" class="button button-primary button-large">' . esc_html__( 'Continue', 'premiumpress-directory' ) . '</button>';
			} else {
				if ( ! in_array( $step, array( 'type', 'niche', 'design' ), true ) ) { // Picking a card is the answer on these.
					echo '<button type="submit" class="button button-primary button-large">' . esc_html__( 'Continue', 'premiumpress-directory' ) . '</button> ';
				}
				echo '<button type="submit" name="skip" value="1" class="button-link">' . esc_html__( 'Skip this step', 'premiumpress-directory' ) . '</button>';
			}
			echo '</p></form>';
		}
		echo '</div>';
		if ( 'done' !== $step ) {
			echo '<p class="ppd-wizard__exit"><a href="' . esc_url( PremiumPress_Admin_UI::url( PremiumPress_Admin_UI::OVERVIEW ) ) . '">' . esc_html__( 'Exit setup', 'premiumpress-directory' ) . '</a></p>';
		}
		echo '</div>';
		PremiumPress_Admin_UI::close();
	}
}
