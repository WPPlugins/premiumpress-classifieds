<?php
/**
 * Sample content: a handful of realistic example ads (real map positions, prices
 * and ad types) so a new site can see how everything works.
 * Everything created is tagged, so "Remove sample content" takes it all away
 * again — items, their photos, and any categories or places it added.

 *
 * @package PremiumPress
 */

defined( 'ABSPATH' ) || exit;

final class PPClassifieds_Sample {

	const FLAG = '_ppclassifieds_sample';

	/**
	 * Sample items for the active site type (filter `ppclassifieds_sample_items`).
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function items(): array {
		$items = array();
		if ( 'classifieds' === PPClassifieds_Profiles::current()['key'] ) {
			$items = array(
				array(
					'title'    => __( 'Mountain bike, 21 gears', 'premiumpress-classifieds' ),
					'content'  => __( 'Aluminium frame, front suspension and new tyres last spring. Ridden on weekends only and serviced every year. Medium frame, suits riders from about 5\'6" to 5\'11". Collection only.', 'premiumpress-classifieds' ),
					'category' => __( 'Bikes', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'sale' ),
					'meta'     => array(
						'address'   => '12 Mare Street',
						'city'      => 'London',
						'postcode'  => 'E8 4RP',
						'lat'       => '51.54210',
						'lng'       => '-0.05600',
						'price'     => '180',
						'condition' => 'Good',
					),
				),
				array(
					'title'    => __( 'Oak dining table and four chairs', 'premiumpress-classifieds' ),
					'content'  => __( 'Solid oak table (150 x 90 cm) with four matching chairs. A few light marks on the top, otherwise in great shape. We are moving and it will not fit the new flat.', 'premiumpress-classifieds' ),
					'category' => __( 'Furniture', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'sale' ),
					'meta'     => array(
						'address'   => '40 Upper Street',
						'city'      => 'London',
						'postcode'  => 'N1 0PN',
						'lat'       => '51.53650',
						'lng'       => '-0.10340',
						'price'     => '240',
						'condition' => 'Good',
					),
				),
				array(
					'title'    => __( 'Children\'s books, a box of 30', 'premiumpress-classifieds' ),
					'content'  => __( 'Picture books and early readers for ages 3 to 7, all clean and complete. Free to anyone who can collect this week.', 'premiumpress-classifieds' ),
					'category' => __( 'Books', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'free' ),
					'meta'     => array(
						'address'   => '5 Stoke Newington Church Street',
						'city'      => 'London',
						'postcode'  => 'N16 0NX',
						'lat'       => '51.56220',
						'lng'       => '-0.08080',
						'condition' => 'Good',
					),
				),
				array(
					'title'    => __( 'Camping tent for four, to rent', 'premiumpress-classifieds' ),
					'content'  => __( 'Easy pitch four-person tent with porch, footprint and pegs. Rent it for a weekend or a week; collection and return in Clapham.', 'premiumpress-classifieds' ),
					'category' => __( 'Outdoor', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'rent' ),
					'meta'     => array(
						'address'   => '22 Clapham High Street',
						'city'      => 'London',
						'postcode'  => 'SW4 7UR',
						'lat'       => '51.46240',
						'lng'       => '-0.13830',
						'price'     => '25',
						'condition' => 'Like new',
						'ct_price_period' => 'week',
					),
				),
				array(
					'title'    => __( 'Swap: acoustic guitar for a keyboard', 'premiumpress-classifieds' ),
					'content'  => __( 'Full-size acoustic guitar with gig bag and spare strings. Looking to swap for a 61-key keyboard in working order.', 'premiumpress-classifieds' ),
					'category' => __( 'Music', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'swap' ),
					'meta'     => array(
						'address'   => '8 Camden High Street',
						'city'      => 'London',
						'postcode'  => 'NW1 0JH',
						'lat'       => '51.53530',
						'lng'       => '-0.13970',
						'condition' => 'Good',
					),
				),
				array(
					'title'    => __( 'Smartphone, 128 GB, unlocked', 'premiumpress-classifieds' ),
					'content'  => __( 'Unlocked and reset, with the original box and charger. Battery health 89%. Screen protector fitted since day one, no scratches.', 'premiumpress-classifieds' ),
					'category' => __( 'Electronics', 'premiumpress-classifieds' ),
					'terms'    => array( PPClassifieds_Ads::TAX => 'sale' ),
					'meta'     => array(
						'address'   => '60 Rye Lane',
						'city'      => 'London',
						'postcode'  => 'SE15 5BY',
						'lat'       => '51.47070',
						'lng'       => '-0.06840',
						'price'     => '210',
						'condition' => 'Like new',
					),
				),
			);
		}

		return (array) apply_filters( 'ppclassifieds_sample_items', $items, PPClassifieds_Profiles::current()['key'] );
	}

	public static function has_sample(): bool {
		return (bool) get_posts(
			array(
				'post_type'      => PPClassifieds_Post_Types::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
	}

	/** Create the sample items. Returns how many were added. */
	public static function import(): int {
		if ( self::has_sample() ) {
			return 0;
		}
		$count = 0;
		$place = self::term( __( 'London', 'premiumpress-classifieds' ), PPClassifieds_Post_Types::TAX_LOCATION );
		foreach ( self::items() as $item ) {
			$id = wp_insert_post(
				array(
					'post_type'    => PPClassifieds_Post_Types::TYPE,
					'post_status'  => 'publish',
					'post_title'   => (string) $item['title'],
					'post_content' => '<!-- wp:paragraph --><p>' . esc_html( (string) $item['content'] ) . '</p><!-- /wp:paragraph -->',
					'post_author'  => get_current_user_id(),
				),
				true
			);
			if ( is_wp_error( $id ) ) {
				continue;
			}
			update_post_meta( $id, self::FLAG, '1' );
			foreach ( (array) $item['meta'] as $key => $value ) {
				update_post_meta( $id, $key, $value );
			}
			foreach ( (array) ( $item['terms'] ?? array() ) as $tax => $slug ) {
				if ( taxonomy_exists( (string) $tax ) ) {
					wp_set_object_terms( (int) $id, array( (string) $slug ), (string) $tax );
				}
			}
			if ( ! empty( $item['hours'] ) ) {
				update_post_meta( $id, PPClassifieds_Meta::HOURS_META, $item['hours'] );
			}
			$cat = self::term( (string) $item['category'], PPClassifieds_Post_Types::TAX_CATEGORY );
			if ( $cat ) {
				wp_set_object_terms( $id, array( $cat ), PPClassifieds_Post_Types::TAX_CATEGORY );
			}
			if ( $place && ! empty( $item['meta']['city'] ) ) {
				wp_set_object_terms( $id, array( $place ), PPClassifieds_Post_Types::TAX_LOCATION );
			}
			if ( ! empty( $item['image'] ) ) {
				$att = self::image( (string) $item['image'], (int) $id, (string) $item['title'] );
				if ( $att ) {
					set_post_thumbnail( $id, $att );
				}
			}
			++$count;
		}
		return $count;
	}

	/** Existing term id by name, or a new one tagged as sample content. */
	private static function term( string $name, string $taxonomy ): int {
		$found = term_exists( $name, $taxonomy );
		if ( $found ) {
			return (int) ( is_array( $found ) ? $found['term_id'] : $found );
		}
		$made = wp_insert_term( $name, $taxonomy );
		if ( is_wp_error( $made ) ) {
			return 0;
		}
		update_term_meta( (int) $made['term_id'], self::FLAG, '1' );
		return (int) $made['term_id'];
	}

	/** Copy a bundled photo into the media library, attached to the item. */
	private static function image( string $name, int $post_id, string $title ): int {
		$src = PPCLASSIFIEDS_DIR . 'assets/sample/' . sanitize_file_name( $name ) . '.webp';
		if ( ! is_readable( $src ) ) {
			return 0;
		}
		$upload = wp_upload_bits( 'ppclassifieds-sample-' . $name . '.webp', null, (string) file_get_contents( $src ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local bundled file.
		if ( ! empty( $upload['error'] ) ) {
			return 0;
		}
		$att = wp_insert_attachment(
			array(
				'post_mime_type' => 'image/webp',
				'post_title'     => $title,
				'post_status'    => 'inherit',
			),
			$upload['file'],
			$post_id
		);
		if ( is_wp_error( $att ) || ! $att ) {
			return 0;
		}
		update_post_meta( $att, self::FLAG, '1' );
		wp_update_attachment_metadata( $att, wp_generate_attachment_metadata( $att, $upload['file'] ) );
		return (int) $att;
	}

	/** Delete every sample item, photo and sample-created term. Returns items removed. */
	public static function remove(): int {
		$posts = get_posts(
			array(
				'post_type'      => array( PPClassifieds_Post_Types::TYPE, 'attachment' ),
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			)
		);
		$count = 0;
		foreach ( $posts as $id ) {
			if ( 'attachment' === get_post_type( $id ) ) {
				wp_delete_attachment( (int) $id, true );
			} else {
				wp_delete_post( (int) $id, true );
				++$count;
			}
		}
		foreach ( array( PPClassifieds_Post_Types::TAX_CATEGORY, PPClassifieds_Post_Types::TAX_LOCATION ) as $tax ) {
			$terms = get_terms(
				array(
					'taxonomy'   => $tax,
					'hide_empty' => false,
					'meta_key'   => self::FLAG, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'fields'     => 'ids',
				)
			);
			foreach ( is_array( $terms ) ? $terms : array() as $term_id ) {
				// Keep a sample-created term the site owner has since used for real items.
				$term = get_term( (int) $term_id, $tax );
				if ( $term instanceof WP_Term && 0 === (int) $term->count ) {
					wp_delete_term( (int) $term_id, $tax );
				}
			}
		}
		return $count;
	}
}
