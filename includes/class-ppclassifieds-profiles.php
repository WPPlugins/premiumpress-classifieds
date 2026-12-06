<?php
/**
 * Site types ("profiles"). One plugin serves every PremiumPress niche, the way the
 * themes do: a profile sets the labels, the listing fields, which sections apply
 * and which theme the Upgrade screen points to.
 *
 * The chosen profile lives in the theme's own option (`ppt_theme`) with the
 * theme's keys, so a site that upgrades opens the matching theme in the same
 * niche. Field keys and option values also match the theme's, so field data
 * carries over unchanged.
 *
 * Only released profiles are enabled (filter `ppclassifieds_enabled_profiles`).
 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPClassifieds_Profiles {

	/** Shared with the PremiumPress themes. */
	const OPTION = 'ppt_theme';

	/** @var array<string, array<string, mixed>>|null */
	private static $defs = null;

	/**
	 * Every profile the plugin knows.
	 *
	 * Field types: text, number, select (one option), checkbox (several options,
	 * stored comma-separated like the theme), url. `card` marks fields shown on
	 * listing cards.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		if ( null !== self::$defs ) {
			return self::$defs;
		}

		self::$defs = (array) apply_filters(
			'ppclassifieds_profiles',
			array(
				'classifieds' => array(
					'label'       => __( 'Classified ads', 'premiumpress-classifieds' ),
					'description' => __( 'People post items to sell, rent out, swap or give away, with a price and a location.', 'premiumpress-classifieds' ),
					'singular'    => __( 'Ad', 'premiumpress-classifieds' ),
					'plural'      => __( 'Ads', 'premiumpress-classifieds' ),
					'menu'        => __( 'Classifieds', 'premiumpress-classifieds' ),
					'add_title'   => __( 'Add an ad', 'premiumpress-classifieds' ),
					'theme_name'  => __( 'Classifieds theme', 'premiumpress-classifieds' ),
					'theme_url'   => 'https://www.premiumpress.com/wordpress-classifieds-theme/',
					'sections'    => array( 'contact', 'location' ),
					'schema'      => '',
					'reviews'     => false,
					'filters'     => array(
						array(
							'field' => 'ct_type',
							'type'  => 'select',
						),
						array(
							'field' => 'price',
							'type'  => 'range',
						),
						array(
							'field' => 'condition',
							'type'  => 'select',
						),
					),
					'upgrade_rows' => array(
						array( __( 'Ads, categories, tags and locations', 'premiumpress-classifieds' ), true, true ),
						array( __( 'Search by keyword, category, location, price and distance', 'premiumpress-classifieds' ), true, true ),
						array( __( 'For sale, for rent, swap and free ads', 'premiumpress-classifieds' ), true, true ),
						array( __( 'OpenStreetMap map', 'premiumpress-classifieds' ), true, true ),
						array( __( 'Front-end posting with moderation', 'premiumpress-classifieds' ), true, true ),
						array( __( 'Mark as sold and favourites', 'premiumpress-classifieds' ), true, true ),
						array( __( 'Ready-made homepage designs', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Buy now checkout with escrow', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Offers and price negotiation', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Questions and answers on ads', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Paid and featured ads, with packages', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Payment gateways', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Unlimited custom fields', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Country › City › Area locations', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Saved searches and alerts', 'premiumpress-classifieds' ), false, true ),
						array( __( 'Member messaging and dashboard', 'premiumpress-classifieds' ), false, true ),
						array( __( 'AI site generator', 'premiumpress-classifieds' ), false, true ),
					),
					'sorts'       => array(
						'price_asc'  => array(
							'label' => __( 'Price: low to high', 'premiumpress-classifieds' ),
							'meta'  => 'price',
							'order' => 'ASC',
						),
						'price_desc' => array(
							'label' => __( 'Price: high to low', 'premiumpress-classifieds' ),
							'meta'  => 'price',
							'order' => 'DESC',
						),
					),
					'fields'      => array(
						// Stored exactly like the Classifieds theme: a term of ct_listing_type.
						'ct_type'         => array(
							'label'   => __( 'Ad type', 'premiumpress-classifieds' ),
							'type'    => 'select',
							'tax'     => PPClassifieds_Ads::TAX,
							'options' => PPClassifieds_Ads::type_labels(),
						),
						'price'           => array(
							'label' => __( 'Price', 'premiumpress-classifieds' ),
							'type'  => 'number',
							'money' => true,
							'card'  => true,
							'help'  => __( 'Leave empty for a free item or a swap.', 'premiumpress-classifieds' ),
						),
						PPClassifieds_Ads::PERIOD_META => array(
							'label'   => __( 'Rent is charged', 'premiumpress-classifieds' ),
							'type'    => 'select',
							'options' => PPClassifieds_Ads::period_labels(),
							'help'    => __( 'Only for items for rent.', 'premiumpress-classifieds' ),
						),
						'condition'       => array(
							'label'   => __( 'Condition', 'premiumpress-classifieds' ),
							'type'    => 'select',
							'options' => array( 'New', 'Like new', 'Good', 'Fair', 'For parts' ),
							'card'    => true,
						),
					),
				),
			)
		);

		return self::$defs;
	}

	/** @return array<int, string> Keys of released profiles, in registry order. */
	public static function enabled(): array {
		$on = (array) apply_filters( 'ppclassifieds_enabled_profiles', array( 'classifieds' ) );
		return array_values( array_intersect( array_keys( self::all() ), $on ) );
	}

	/**
	 * The active profile key. The shared option wins when it names an enabled
	 * profile; with a single enabled profile that one is used; otherwise '' until
	 * the site owner chooses.
	 */
	public static function current_key(): string {
		$enabled = self::enabled();
		$saved   = (string) get_option( self::OPTION, '' );
		if ( in_array( $saved, $enabled, true ) ) {
			return $saved;
		}
		if ( 1 === count( $enabled ) ) {
			return $enabled[0];
		}
		return '';
	}

	/** The active profile, falling back to the first enabled one for rendering. */
	public static function current(): array {
		$key = self::current_key();
		if ( '' === $key ) {
			$enabled = self::enabled();
			$key     = $enabled ? $enabled[0] : 'classifieds';
		}
		$all = self::all();
		return $all[ $key ] + array( 'key' => $key );
	}

	/** Does the site owner still need to pick a site type? */
	public static function needs_choice(): bool {
		return '' === self::current_key() && count( self::enabled() ) > 1;
	}

	public static function set( string $key ): bool {
		if ( ! in_array( $key, self::enabled(), true ) ) {
			return false;
		}
		update_option( self::OPTION, $key );
		PPClassifieds_Plugin::request_flush();
		return true;
	}

	/**
	 * Record the profile in the shared option, so a later theme upgrade opens in
	 * the same niche. This plugin runs one site type, and only runs when it is in
	 * charge of the site's listings, so its type is the site's type.
	 */
	public static function remember_single(): void {
		$enabled = self::enabled();
		if ( 1 === count( $enabled ) && (string) get_option( self::OPTION, '' ) !== $enabled[0] ) {
			update_option( self::OPTION, $enabled[0] );
		}
	}

	public static function has_section( string $section ): bool {
		return in_array( $section, (array) self::current()['sections'], true );
	}

	/** @return array<string, array<string, mixed>> */
	public static function fields(): array {
		return (array) self::current()['fields'];
	}

	/**
	 * Every field key any enabled profile uses — registered for all of them, so
	 * switching profile never hides stored data from the REST API.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all_fields(): array {
		$out = array();
		$all = self::all();
		foreach ( self::enabled() as $key ) {
			$out += (array) $all[ $key ]['fields'];
		}
		return $out;
	}

	/** Upgrade link for the active profile, tagged so our site can see which plugin sent the visit. */
	public static function theme_url( string $anchor = '' ): string {
		$url = add_query_arg(
			array(
				'utm_source'   => 'classifieds-plugin',
				'utm_medium'   => 'wp-admin',
				'utm_campaign' => 'classifieds-plugin',
				'utm_term'     => 'wp-admin',
			),
			(string) self::current()['theme_url']
		);
		return '' !== $anchor ? $url . '#' . $anchor : $url;
	}

	/** Currency symbol from the site language: £ for en_GB, € for euro locales, else $. */
	public static function currency_symbol(): string {
		$locale = get_locale();
		$symbol = '$';
		if ( 'en_GB' === $locale ) {
			$symbol = '£';
		} elseif ( preg_match( '/^(de|fr|es|it|nl|pt_PT|fi|el|sk|sl|et|lv|lt|ga)(_|$)/', $locale ) ) {
			$symbol = '€';
		}
		return (string) apply_filters( 'ppclassifieds_currency_symbol', $symbol );
	}

	/**
	 * A field's options as stored value => label. Plain lists store the label itself
	 * (the theme's custom-field style); keyed lists store the theme's own slugs.
	 *
	 * @param array<string, mixed> $field
	 * @return array<string, string>
	 */
	public static function options( array $field ): array {
		$opts = (array) ( $field['options'] ?? array() );
		if ( array_values( $opts ) === $opts ) {
			$opts = array_combine( array_map( 'strval', $opts ), array_map( 'strval', $opts ) );
		}
		return array_map( 'strval', $opts );
	}

	/**
	 * Read a field for a listing. Fields with `tax` are stored as a term of that
	 * taxonomy (the term slug is the value), everything else as post meta.
	 *
	 * @param array<string, mixed> $field
	 */
	public static function get_field( int $post_id, string $key, array $field ): string {
		if ( ! empty( $field['tax'] ) ) {
			$terms = get_the_terms( $post_id, (string) $field['tax'] );
			return is_array( $terms ) && $terms ? (string) $terms[0]->slug : '';
		}
		return (string) get_post_meta( $post_id, $key, true );
	}

	/**
	 * Store a sanitised field value ('' removes it).
	 *
	 * @param array<string, mixed> $field
	 */
	public static function set_field( int $post_id, string $key, array $field, string $value ): void {
		if ( ! empty( $field['tax'] ) ) {
			$tax = (string) $field['tax'];
			if ( ! taxonomy_exists( $tax ) ) {
				return;
			}
			if ( '' === $value ) {
				wp_set_object_terms( $post_id, array(), $tax );
				return;
			}
			if ( ! term_exists( $value, $tax ) ) {
				$labels = self::options( $field );
				wp_insert_term( $labels[ $value ] ?? $value, $tax, array( 'slug' => $value ) );
			}
			wp_set_object_terms( $post_id, array( $value ), $tax );
			return;
		}
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );
		} else {
			update_post_meta( $post_id, $key, $value );
		}
		/**
		 * A profile field was saved (admin or front end). Niche rules hook in here.
		 */
		do_action( 'ppclassifieds_field_saved', $post_id, $key, $value );
	}

	/**
	 * A listing's field ready for display. Niche code can reword it through the
	 * `ppclassifieds_display_field` filter (for example "Free" for a free ad's price).
	 *
	 * @param array<string, mixed> $field
	 */
	public static function display( int $post_id, string $key, array $field ): string {
		$text = self::display_value( $field, self::get_field( $post_id, $key, $field ) );
		return (string) apply_filters( 'ppclassifieds_display_field', $text, $key, $post_id, $field );
	}

	/**
	 * A field's value ready for display: comma-lists spaced, money prefixed.
	 *
	 * @param array<string, mixed> $field
	 */
	public static function display_value( array $field, string $value ): string {
		$value = trim( $value );
		if ( '' === $value ) {
			return '';
		}
		if ( ! empty( $field['money'] ) && is_numeric( $value ) ) {
			$n = (float) $value;
			return self::currency_symbol() . number_format_i18n( $n, floor( $n ) == $n ? 0 : 2 ); // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual
		}
		if ( 'checkbox' === ( $field['type'] ?? '' ) ) {
			return implode( ', ', array_filter( array_map( 'trim', explode( ',', $value ) ) ) );
		}
		if ( 'select' === ( $field['type'] ?? '' ) ) {
			$labels = self::options( $field );
			return $labels[ $value ] ?? $value;
		}
		return $value;
	}
}
