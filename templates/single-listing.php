<?php
/**
 * Single listing: the description plus gallery, details and opening hours.
 *
 * Override by copying to yourtheme/ppclassifieds/single-listing.php.
 *
 * @package PremiumPress
 *
 * @var array{post_id:int, content:string} $args
 */

defined( 'ABSPATH' ) || exit;

$ppclassifieds_id      = (int) $args['post_id'];
$ppclassifieds_images  = PPClassifieds_Listing::image_ids( $ppclassifieds_id );
$ppclassifieds_address = PPClassifieds_Profiles::has_section( 'location' ) ? PPClassifieds_Listing::address( $ppclassifieds_id ) : '';
$ppclassifieds_contact = PPClassifieds_Profiles::has_section( 'contact' );
$ppclassifieds_phone   = $ppclassifieds_contact ? (string) get_post_meta( $ppclassifieds_id, 'phone', true ) : '';
$ppclassifieds_email   = $ppclassifieds_contact ? (string) get_post_meta( $ppclassifieds_id, 'email', true ) : '';
$ppclassifieds_website = $ppclassifieds_contact ? (string) get_post_meta( $ppclassifieds_id, 'website', true ) : '';

// The active profile's own fields that have a value, e.g. Price range, Parking.
$ppclassifieds_details = array();
foreach ( PPClassifieds_Profiles::fields() as $ppclassifieds_key => $ppclassifieds_field ) {
	$ppclassifieds_value = PPClassifieds_Profiles::display( (int) $ppclassifieds_id, $ppclassifieds_key, $ppclassifieds_field );
	if ( '' !== $ppclassifieds_value ) {
		$ppclassifieds_details[ (string) $ppclassifieds_field['label'] ] = $ppclassifieds_value;
	}
}
$ppclassifieds_hours   = PPClassifieds_Profiles::has_section( 'hours' ) ? PPClassifieds_Meta::hours( $ppclassifieds_id ) : array();
$ppclassifieds_open    = PPClassifieds_Listing::open_now( $ppclassifieds_id );
$ppclassifieds_cats    = get_the_terms( $ppclassifieds_id, PPClassifieds_Post_Types::TAX_CATEGORY );
$ppclassifieds_locs    = get_the_terms( $ppclassifieds_id, PPClassifieds_Post_Types::TAX_LOCATION );
$ppclassifieds_point   = PPClassifieds_Profiles::has_section( 'location' ) ? PPClassifieds_Map::point( $ppclassifieds_id ) : null;
$ppclassifieds_rating  = PPClassifieds_Engage::stats( $ppclassifieds_id );

// The theme already shows the featured image, so the gallery lists the others.
$ppclassifieds_featured = (int) get_post_thumbnail_id( $ppclassifieds_id );
$ppclassifieds_gallery  = array_values(
	array_filter(
		$ppclassifieds_images,
		static function ( $id ) use ( $ppclassifieds_featured ) {
			return $id !== $ppclassifieds_featured;
		}
	)
);
?>
<div class="ppd ppd-single">
	<?php echo PPClassifieds_Engage::flash(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in flash(). ?>
	<div class="ppd-single__bar">
		<ul class="ppd-chips" aria-label="<?php esc_attr_e( 'Categories and locations', 'premiumpress-classifieds' ); ?>">
			<?php $ppclassifieds_badge = (string) apply_filters( 'ppclassifieds_card_badge', '', $ppclassifieds_id ); ?>
			<?php if ( '' !== $ppclassifieds_badge ) : ?>
				<li><span class="ppd-chip ppd-chip--status"><?php echo esc_html( $ppclassifieds_badge ); ?></span></li>
			<?php endif; ?>
			<?php if ( PPClassifieds_Lifecycle::is_featured( $ppclassifieds_id ) ) : ?>
				<li><span class="ppd-chip ppd-chip--featured"><?php esc_html_e( 'Featured', 'premiumpress-classifieds' ); ?></span></li>
			<?php endif; ?>
			<?php if ( $ppclassifieds_rating['count'] ) : ?>
				<li><a class="ppd-chip ppd-chip--rating" href="#ppd-reviews">&#9733; <?php echo esc_html( number_format_i18n( $ppclassifieds_rating['avg'], 1 ) . ' (' . number_format_i18n( $ppclassifieds_rating['count'] ) . ')' ); ?></a></li>
			<?php endif; ?>
			<?php foreach ( array_merge( is_array( $ppclassifieds_cats ) ? $ppclassifieds_cats : array(), is_array( $ppclassifieds_locs ) ? $ppclassifieds_locs : array() ) as $ppclassifieds_term ) : ?>
				<li><a class="ppd-chip" href="<?php echo esc_url( (string) get_term_link( $ppclassifieds_term ) ); ?>"><?php echo esc_html( $ppclassifieds_term->name ); ?></a></li>
			<?php endforeach; ?>
		</ul>
		<?php echo PPClassifieds_Engage::fav_button( $ppclassifieds_id, 'ppd-fav-form--single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in fav_button(). ?>
	</div>

	<?php if ( $ppclassifieds_gallery ) : ?>
		<div class="ppd-gallery">
			<?php foreach ( $ppclassifieds_gallery as $ppclassifieds_img ) : ?>
				<a class="ppd-gallery__item" href="<?php echo esc_url( (string) wp_get_attachment_image_url( $ppclassifieds_img, 'large' ) ); ?>">
					<?php echo wp_get_attachment_image( $ppclassifieds_img, 'medium_large', false, array( 'loading' => 'lazy' ) ); ?>
				</a>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<div class="ppd-single__body">
		<div class="ppd-single__main">
			<?php echo $args['content']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- already-filtered post content. ?>
			<?php echo PPClassifieds_Engage::reviews_html( $ppclassifieds_id ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>
			<?php do_action( 'ppclassifieds_single_after_content', $ppclassifieds_id ); ?>
		</div>

		<?php // The sidebar always has at least the report link. ?>
			<aside class="ppd-single__side">
				<?php if ( $ppclassifieds_details ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title"><?php esc_html_e( 'Details', 'premiumpress-classifieds' ); ?></h2>
						<dl class="ppd-details">
							<?php foreach ( $ppclassifieds_details as $ppclassifieds_label => $ppclassifieds_value ) : ?>
								<dt><?php echo esc_html( $ppclassifieds_label ); ?></dt>
								<dd><?php echo esc_html( $ppclassifieds_value ); ?></dd>
							<?php endforeach; ?>
						</dl>
					</section>
				<?php endif; ?>

				<?php if ( $ppclassifieds_address || $ppclassifieds_phone || $ppclassifieds_email || $ppclassifieds_website ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title"><?php esc_html_e( 'Contact', 'premiumpress-classifieds' ); ?></h2>
						<dl class="ppd-details">
							<?php if ( $ppclassifieds_address ) : ?>
								<dt><?php esc_html_e( 'Address', 'premiumpress-classifieds' ); ?></dt>
								<dd><?php echo esc_html( $ppclassifieds_address ); ?></dd>
							<?php endif; ?>
							<?php if ( $ppclassifieds_phone ) : ?>
								<dt><?php esc_html_e( 'Phone', 'premiumpress-classifieds' ); ?></dt>
								<dd><a href="<?php echo esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $ppclassifieds_phone ) ); ?>"><?php echo esc_html( $ppclassifieds_phone ); ?></a></dd>
							<?php endif; ?>
							<?php if ( $ppclassifieds_email ) : ?>
								<dt><?php esc_html_e( 'Email', 'premiumpress-classifieds' ); ?></dt>
								<dd><a href="<?php echo esc_url( 'mailto:' . antispambot( sanitize_email( $ppclassifieds_email ) ) ); ?>"><?php echo esc_html( antispambot( sanitize_email( $ppclassifieds_email ) ) ); ?></a></dd>
							<?php endif; ?>
							<?php if ( $ppclassifieds_website ) : ?>
								<dt><?php esc_html_e( 'Website', 'premiumpress-classifieds' ); ?></dt>
								<dd><a href="<?php echo esc_url( $ppclassifieds_website ); ?>" rel="nofollow ugc noopener" target="_blank"><?php echo esc_html( (string) preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $ppclassifieds_website ) ) ); ?></a></dd>
							<?php endif; ?>
						</dl>
					</section>
				<?php endif; ?>

				<?php if ( $ppclassifieds_point ) : ?>
					<section class="ppd-card-box ppd-card-box--map">
						<?php echo PPClassifieds_Map::markup( array( $ppclassifieds_point ), 'ppd-map--single', __( 'Location map', 'premiumpress-classifieds' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in markup(). ?>
						<a class="ppd-directions" href="<?php echo esc_url( 'https://www.openstreetmap.org/directions?to=' . rawurlencode( $ppclassifieds_point['lat'] . ',' . $ppclassifieds_point['lng'] ) ); ?>" target="_blank" rel="noopener nofollow"><?php esc_html_e( 'Get directions', 'premiumpress-classifieds' ); ?></a>
					</section>
				<?php endif; ?>

				<?php if ( $ppclassifieds_hours ) : ?>
					<section class="ppd-card-box">
						<h2 class="ppd-card-box__title">
							<?php esc_html_e( 'Opening hours', 'premiumpress-classifieds' ); ?>
							<?php if ( null !== $ppclassifieds_open ) : ?>
								<span class="ppd-badge <?php echo $ppclassifieds_open ? 'is-open' : 'is-closed'; ?>"><?php echo $ppclassifieds_open ? esc_html__( 'Open now', 'premiumpress-classifieds' ) : esc_html__( 'Closed now', 'premiumpress-classifieds' ); ?></span>
							<?php endif; ?>
						</h2>
						<table class="ppd-hours-table">
							<tbody>
								<?php
								$ppclassifieds_today = strtolower( current_datetime()->format( 'D' ) );
								foreach ( PPClassifieds_Meta::days() as $ppclassifieds_day => $ppclassifieds_label ) :
									$ppclassifieds_d = $ppclassifieds_hours[ $ppclassifieds_day ] ?? array();
									?>
									<tr<?php echo $ppclassifieds_day === $ppclassifieds_today ? ' class="is-today"' : ''; ?>>
										<th scope="row"><?php echo esc_html( $ppclassifieds_label ); ?></th>
										<td>
											<?php
											if ( empty( $ppclassifieds_d['open'] ) ) {
												esc_html_e( 'Closed', 'premiumpress-classifieds' );
											} elseif ( ! empty( $ppclassifieds_d['h24'] ) ) {
												esc_html_e( 'Open 24 hours', 'premiumpress-classifieds' );
											} else {
												echo esc_html( implode( ', ', array_map( array( 'PPClassifieds_Listing', 'format_range' ), $ppclassifieds_d['ranges'] ) ) );
											}
											?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					</section>
				<?php endif; ?>

				<?php echo PPClassifieds_Frontend::template( 'listing-forms', array( 'post_id' => $ppclassifieds_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- template escapes. ?>
			</aside>
	</div>
</div>
