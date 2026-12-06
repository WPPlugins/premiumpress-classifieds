<?php
/**
 * Front-end submission and "My listings".
 *
 * - `ppclassifieds/submit` block / `[ppclassifieds_submit]`: add or edit your own item.
 *   Signed-in members only; guests get log-in / register links that bring them
 *   back to the form. New items go to Pending when moderation is on.
 * - `ppclassifieds/my-listings` block / `[ppclassifieds_my_listings]`: the member's
 *   items with status, and View / Edit / Renew / Delete.
 *
 * Forms post to admin-post.php with a nonce plus PPClassifieds_Antispam; images
 * are checked for type and size and attached to the item (the theme's gallery rule).
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPClassifieds_Submit {

	const ACTION     = 'ppclassifieds_submit';
	const ITEM       = 'ppclassifieds_item';
	const MAX_IMAGES = 8;
	const MAX_BYTES  = 5242880; // 5 MB per image.

	public function register(): void {
		add_shortcode( 'ppclassifieds_submit', array( __CLASS__, 'render_form' ) );
		add_shortcode( 'ppclassifieds_my_listings', array( __CLASS__, 'render_account' ) );
		add_action( 'init', array( $this, 'blocks' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_post_nopriv_' . self::ACTION, array( $this, 'handle' ) );
		add_action( 'admin_post_' . self::ITEM, array( $this, 'item_action' ) );
	}

	public function blocks(): void {
		register_block_type( PPCLASSIFIEDS_DIR . 'blocks/submit', array( 'render_callback' => array( __CLASS__, 'render_form' ) ) );
		register_block_type( PPCLASSIFIEDS_DIR . 'blocks/my-listings', array( 'render_callback' => array( __CLASS__, 'render_account' ) ) );
	}

	/** Can the current user edit this item from the front end? */
	public static function can_edit( int $post_id ): bool {
		$post = get_post( $post_id );
		if ( ! $post || PPClassifieds_Post_Types::TYPE !== $post->post_type || 'trash' === $post->post_status ) {
			return false;
		}
		return ( is_user_logged_in() && (int) $post->post_author === get_current_user_id() ) || current_user_can( 'edit_post', $post_id );
	}

	/** Log-in / register prompt that returns to the current page. */
	private static function sign_in_prompt( string $message ): string {
		$here  = ( is_ssl() ? 'https://' : 'http://' ) . sanitize_text_field( wp_unslash( $_SERVER['HTTP_HOST'] ?? '' ) ) . esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		$html  = '<div class="ppd ppd-signin"><p>' . esc_html( $message ) . '</p><p>';
		$html .= '<a class="ppd-button wp-element-button" href="' . esc_url( wp_login_url( $here ) ) . '">' . esc_html__( 'Log in', 'premiumpress-classifieds' ) . '</a>';
		if ( get_option( 'users_can_register' ) ) {
			$html .= ' <a class="ppd-button ppd-button--ghost" href="' . esc_url( add_query_arg( 'redirect_to', rawurlencode( $here ), wp_registration_url() ) ) . '">' . esc_html__( 'Create an account', 'premiumpress-classifieds' ) . '</a>';
		}
		return $html . '</p></div>';
	}

	/** Notice passed back after a redirect (?ppd_msg=…). */
	private static function flash(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only.
		$code = isset( $_GET['ppd_msg'] ) ? sanitize_key( wp_unslash( $_GET['ppd_msg'] ) ) : '';
		$p    = PPClassifieds_Profiles::current();
		$one  = mb_strtolower( (string) $p['singular'] );
		$map  = array(
			/* translators: %s: item name, e.g. listing */
			'pending'  => array( 'success', sprintf( __( 'Thanks! Your %s has been sent for approval. We\'ll email you when it\'s live.', 'premiumpress-classifieds' ), $one ) ),
			/* translators: %s: item name */
			'live'     => array( 'success', sprintf( __( 'Your %s is live.', 'premiumpress-classifieds' ), $one ) ),
			'saved'    => array( 'success', __( 'Your changes have been saved.', 'premiumpress-classifieds' ) ),
			/* translators: %s: item name */
			'deleted'  => array( 'success', sprintf( __( 'The %s has been deleted.', 'premiumpress-classifieds' ), $one ) ),
			/* translators: %s: item name */
			'renewed'  => array( 'success', sprintf( __( 'The %s has been renewed.', 'premiumpress-classifieds' ), $one ) ),
			'spam'     => array( 'error', __( 'Sorry, that didn\'t go through. Please wait a moment and try again.', 'premiumpress-classifieds' ) ),
			'denied'   => array( 'error', __( 'You can\'t change that item.', 'premiumpress-classifieds' ) ),
			'title'    => array( 'error', __( 'Please add a title.', 'premiumpress-classifieds' ) ),
			'terms'    => array( 'error', __( 'Please agree to the terms to continue.', 'premiumpress-classifieds' ) ),
			'image'    => array( 'error', __( 'One of the images couldn\'t be used. Images must be JPG, PNG, WebP or GIF and under 5 MB.', 'premiumpress-classifieds' ) ),
			'failed'   => array( 'error', __( 'Something went wrong. Please try again.', 'premiumpress-classifieds' ) ),
		);
		/** Niche code adds its own notices (e.g. "Marked as sold"). */
		$map = (array) apply_filters( 'ppclassifieds_flash_messages', $map, $one );
		if ( ! isset( $map[ $code ] ) ) {
			return '';
		}
		return '<div class="ppd-alert ppd-alert--' . esc_attr( $map[ $code ][0] ) . '" role="' . ( 'error' === $map[ $code ][0] ? 'alert' : 'status' ) . '">' . esc_html( $map[ $code ][1] ) . '</div>';
	}

	/** The add / edit form. */
	public static function render_form(): string {
		wp_enqueue_style( 'ppclassifieds-frontend' );
		$p = PPClassifieds_Profiles::current();
		if ( ! is_user_logged_in() ) {
			/* translators: %s: item name, e.g. listing */
			return self::sign_in_prompt( sprintf( __( 'Log in or create a free account to add your %s.', 'premiumpress-classifieds' ), mb_strtolower( (string) $p['singular'] ) ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- which item to load; ownership is checked.
		$edit = isset( $_GET['edit'] ) ? absint( $_GET['edit'] ) : 0;
		if ( $edit && ! self::can_edit( $edit ) ) {
			return '<div class="ppd"><div class="ppd-alert ppd-alert--error" role="alert">' . esc_html__( 'You can\'t edit that item.', 'premiumpress-classifieds' ) . '</div></div>';
		}

		return self::flash() . PPClassifieds_Frontend::template(
			'submit-form',
			array(
				'post_id' => $edit,
				'action'  => self::ACTION,
			)
		);
	}

	/** Handle the add / edit form. */
	public function handle(): void {
		$back = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		$back = remove_query_arg( 'ppd_msg', $back );

		if ( ! is_user_logged_in() ) {
			wp_safe_redirect( wp_login_url( $back ) );
			exit;
		}
		$nonce = isset( $_POST['_ppd_nonce'] ) ? sanitize_key( wp_unslash( $_POST['_ppd_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::ACTION ) ) {
			self::back( $back, 'failed' );
		}
		$in = wp_unslash( $_POST ); // Each value is cleaned below or by the meta sanitisers.
		if ( is_wp_error( PPClassifieds_Antispam::check( self::ACTION, $in ) ) ) {
			self::back( $back, 'spam' );
		}

		$id = isset( $in['post_id'] ) ? absint( $in['post_id'] ) : 0;
		if ( $id && ! self::can_edit( $id ) ) {
			self::back( $back, 'denied' );
		}
		$title = isset( $in['ppd_title'] ) ? sanitize_text_field( (string) $in['ppd_title'] ) : '';
		if ( '' === $title ) {
			self::back( $back, 'title' );
		}
		$terms_page = PPClassifieds_Settings::get()['terms_page'];
		if ( ! $id && $terms_page && empty( $in['ppd_terms'] ) ) {
			self::back( $back, 'terms' );
		}

		$moderate = PPClassifieds_Settings::get()['moderate'] && ! current_user_can( 'publish_posts' );
		$data     = array(
			'post_type'    => PPClassifieds_Post_Types::TYPE,
			'post_title'   => $title,
			'post_content' => isset( $in['ppd_description'] ) ? wp_kses_post( (string) $in['ppd_description'] ) : '',
		);

		if ( $id ) {
			$data['ID'] = $id;
			// Editing keeps the current status: a live item stays live.
			$result = wp_update_post( wp_slash( $data ), true );
		} else {
			$data['post_author'] = get_current_user_id();
			// Saved as a draft first; it goes to Pending or live once its details are
			// stored, so the "new item" email and the first publish see complete data.
			$data['post_status'] = 'draft';
			$result              = wp_insert_post( wp_slash( $data ), true );
		}
		if ( is_wp_error( $result ) || ! $result ) {
			self::back( $back, 'failed' );
		}
		$id = (int) $result;

		self::save_terms( $id, $in );
		self::save_meta( $id, $in );
		$image_error = self::save_images( $id );

		$code = 'saved';
		if ( empty( $data['ID'] ) ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => $moderate ? 'pending' : 'publish',
				)
			);
			$code = $moderate ? 'pending' : 'live';
		}
		if ( $image_error ) {
			$code = 'image';
		}

		// Back to the form with the item loaded, so the member can keep editing.
		self::back( add_query_arg( 'edit', $id, remove_query_arg( 'edit', $back ) ), $code );
	}

	/** @param array<string, mixed> $in */
	private static function save_terms( int $id, array $in ): void {
		foreach ( array(
			'ppd_cat' => PPClassifieds_Post_Types::TAX_CATEGORY,
			'ppd_loc' => PPClassifieds_Post_Types::TAX_LOCATION,
		) as $field => $tax ) {
			if ( ! isset( $in[ $field ] ) ) {
				continue;
			}
			$term = absint( $in[ $field ] );
			// Only existing terms: visitors can't create categories or places.
			$ok = $term && get_term( $term, $tax ) instanceof WP_Term;
			wp_set_object_terms( $id, $ok ? array( $term ) : array(), $tax );
		}
	}

	/** @param array<string, mixed> $in */
	private static function save_meta( int $id, array $in ): void {
		$text = array();
		if ( PPClassifieds_Profiles::has_section( 'contact' ) ) {
			$text += PPClassifieds_Meta::contact_fields();
		}
		if ( PPClassifieds_Profiles::has_section( 'location' ) ) {
			$text += PPClassifieds_Meta::location_fields();
		}
		foreach ( $text as $key => $def ) {
			$raw   = isset( $in['ppd'][ $key ] ) ? trim( (string) $in['ppd'][ $key ] ) : '';
			$value = 'email' === $def[1] ? sanitize_email( $raw ) : ( 'url' === $def[1] ? esc_url_raw( $raw ) : sanitize_text_field( $raw ) );
			if ( '' === $value ) {
				delete_post_meta( $id, $key );
			} else {
				update_post_meta( $id, $key, $value );
			}
		}
		foreach ( PPClassifieds_Profiles::fields() as $key => $field ) {
			PPClassifieds_Profiles::set_field( $id, $key, $field, PPClassifieds_Meta::sanitize_field( $field, $in['ppd_f'][ $key ] ?? '' ) );
		}
		if ( PPClassifieds_Profiles::has_section( 'hours' ) && isset( $in['ppd_hours'] ) && is_array( $in['ppd_hours'] ) ) {
			$hours = PPClassifieds_Meta::sanitize_hours( $in['ppd_hours'] );
			$any   = false;
			foreach ( $hours as $d ) {
				$any = $any || ! empty( $d['open'] );
			}
			if ( $any ) {
				update_post_meta( $id, PPClassifieds_Meta::HOURS_META, $hours );
			} else {
				delete_post_meta( $id, PPClassifieds_Meta::HOURS_META );
			}
		}
		// A changed address needs fresh coordinates.
		if ( PPClassifieds_Profiles::has_section( 'location' ) && PPClassifieds_Geo::lookup_enabled() ) {
			$address = PPClassifieds_Listing::address( $id );
			if ( (string) get_post_meta( $id, '_ppclassifieds_geo_for', true ) !== md5( $address ) ) {
				delete_post_meta( $id, 'lat' );
				delete_post_meta( $id, 'lng' );
				$found = '' !== $address ? PPClassifieds_Geo::geocode( $address ) : null;
				if ( $found ) {
					update_post_meta( $id, 'lat', (string) $found['lat'] );
					update_post_meta( $id, 'lng', (string) $found['lng'] );
				}
				update_post_meta( $id, '_ppclassifieds_geo_for', md5( $address ) );
			}
		}
	}

	/** Attach uploaded images; the first becomes the main image if none is set. Returns true on any rejected file. */
	private static function save_images( int $id ): bool {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified in handle().
		if ( empty( $_FILES['ppd_images']['name'] ) || ! is_array( $_FILES['ppd_images']['name'] ) ) {
			return false;
		}
		// The submit form posts to admin-post.php, which has already loaded the media and upload functions.
		// Each part of the upload is cleaned on its own; the browser's own file type is never used.
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified in handle().
		$names  = map_deep( (array) $_FILES['ppd_images']['name'], 'sanitize_file_name' );
		// One file per field: anything else (nested arrays) is refused rather than half-read.
		if ( count( $names ) !== count( array_filter( $names, 'is_string' ) ) ) {
			return true;
		}
		$tmps   = isset( $_FILES['ppd_images']['tmp_name'] ) ? array_map( 'strval', (array) $_FILES['ppd_images']['tmp_name'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- temporary paths set by PHP, each validated with is_uploaded_file() below.
		$errors = isset( $_FILES['ppd_images']['error'] ) ? array_map( 'intval', (array) $_FILES['ppd_images']['error'] ) : array();
		$sizes  = isset( $_FILES['ppd_images']['size'] ) ? array_map( 'intval', (array) $_FILES['ppd_images']['size'] ) : array();
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		$room    = self::MAX_IMAGES - count( PPClassifieds_Listing::image_ids( $id ) );
		$allowed = array(
			'jpg|jpeg|jpe' => 'image/jpeg',
			'png'          => 'image/png',
			'webp'         => 'image/webp',
			'gif'          => 'image/gif',
		);
		$error   = false;

		foreach ( array_keys( $names ) as $i ) {
			$code = $errors[ $i ] ?? UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_NO_FILE === $code ) {
				continue;
			}
			if ( $room < 1 ) {
				break;
			}
			$tmp   = $tmps[ $i ] ?? '';
			$size  = $sizes[ $i ] ?? 0;
			$valid = UPLOAD_ERR_OK === $code && '' !== $tmp && is_uploaded_file( $tmp ) && $size > 0 && $size <= self::MAX_BYTES;
			$check = $valid ? wp_check_filetype_and_ext( $tmp, $names[ $i ], $allowed ) : array( 'type' => false );
			if ( ! $valid || empty( $check['type'] ) || ! @getimagesize( $tmp ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
				$error = true;
				continue;
			}
			$file = array(
				'name'     => $names[ $i ],
				'type'     => (string) $check['type'],
				'tmp_name' => $tmp,
				'error'    => $code,
				'size'     => $size,
			);
			$moved = wp_handle_upload(
				$file,
				array(
					'test_form' => false,
					'mimes'     => $allowed,
				)
			);
			if ( empty( $moved['file'] ) ) {
				$error = true;
				continue;
			}
			$att = wp_insert_attachment(
				array(
					'post_mime_type' => $moved['type'],
					'post_title'     => sanitize_text_field( pathinfo( $file['name'], PATHINFO_FILENAME ) ),
					'post_status'    => 'inherit',
					'post_author'    => get_current_user_id(),
				),
				$moved['file'],
				$id
			);
			if ( is_wp_error( $att ) || ! $att ) {
				$error = true;
				continue;
			}
			wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $moved['file'] ) );
			if ( ! has_post_thumbnail( $id ) ) {
				set_post_thumbnail( $id, $att );
			}
			--$room;
		}
		return $error;
	}

	/** View / edit / renew / delete from My listings. */
	public function item_action(): void {
		$back = remove_query_arg( 'ppd_msg', wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
		$id   = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
		$do   = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		check_admin_referer( self::ITEM . '_' . $do . '_' . $id );
		if ( ! self::can_edit( $id ) ) {
			self::back( $back, 'denied' );
		}
		if ( 'delete' === $do ) {
			wp_trash_post( $id );
			self::back( $back, 'deleted' );
		}
		if ( 'renew' === $do && PPClassifieds_Lifecycle::is_expired( $id ) ) {
			PPClassifieds_Lifecycle::renew( $id );
			self::back( $back, 'renewed' );
		}
		/** Niche actions (e.g. mark sold). Return a notice code when handled. */
		$code = (string) apply_filters( 'ppclassifieds_item_action', '', $do, $id );
		if ( '' !== $code ) {
			self::back( $back, $code );
		}
		self::back( $back, 'failed' );
	}

	public static function item_url( int $id, string $do ): string {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => self::ITEM,
					'do'     => $do,
					'id'     => $id,
				),
				admin_url( 'admin-post.php' )
			),
			self::ITEM . '_' . $do . '_' . $id
		);
	}

	/** The member's own items. */
	public static function render_account(): string {
		wp_enqueue_style( 'ppclassifieds-frontend' );
		$p = PPClassifieds_Profiles::current();
		if ( ! is_user_logged_in() ) {
			/* translators: %s: plural item name, e.g. listings */
			return self::sign_in_prompt( sprintf( __( 'Log in to manage your %s.', 'premiumpress-classifieds' ), mb_strtolower( (string) $p['plural'] ) ) );
		}
		return self::flash() . PPClassifieds_Frontend::template( 'my-listings', array( 'user_id' => get_current_user_id() ) );
	}

	/** Redirect back with a message code and stop. */
	private static function back( string $url, string $code ): void {
		wp_safe_redirect( add_query_arg( 'ppd_msg', $code, $url ) );
		exit;
	}
}
