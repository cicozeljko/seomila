<?php
/**
 * Term meta fields view.
 *
 * @package SeoMila
 *
 * @var \WP_Term|null        $term     Term being edited, or null on add.
 * @var string               $taxonomy Taxonomy name.
 * @var array<string, mixed> $values   Sanitized term metadata.
 */

defined( 'ABSPATH' ) || exit;

$seomila_is_edit    = $term instanceof \WP_Term;
$seomila_group      = \SeoMila\Editor\TermMetaBox::GROUP;
$seomila_nonce_name = \SeoMila\Editor\TermMetaBox::NONCE;
$seomila_nonce      = $seomila_is_edit
	? 'seomila_save_term_meta_' . $term->term_id
	: 'seomila_save_term_meta_new_' . $taxonomy;
$seomila_nonce_html = wp_nonce_field( $seomila_nonce, $seomila_nonce_name, false, false );

$seomila_image_id    = \SeoMila\Core\Value::int( $values[ \SeoMila\Metadata\Fields::SOCIAL_IMAGE ] ?? 0 );
$seomila_image_url   = $seomila_image_id > 0 ? wp_get_attachment_image_url( $seomila_image_id, 'medium' ) : '';
$seomila_image_title = '';

if ( $seomila_image_id > 0 ) {
	$seomila_image_title = trim( (string) get_the_title( $seomila_image_id ) );

	if ( '' === $seomila_image_title ) {
		$seomila_image_title = (string) wp_basename( (string) get_attached_file( $seomila_image_id ) );
	}
}

$seomila_wrap_field = static function ( string $key, string $label, string $control, string $description = '' ) use ( $seomila_is_edit ): void {
	$id           = 'seomila-term-' . $key;
	$control_html = $control;

	if ( '' !== $description ) {
		$control_html .= '<p class="description">' . esc_html( $description ) . '</p>';
	}

	if ( $seomila_is_edit ) {
		printf(
			'<tr class="form-field seomila-term-field"><th scope="row"><label for="%1$s">%2$s</label></th><td>%3$s</td></tr>',
			esc_attr( $id ),
			esc_html( $label ),
			$control_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Control HTML is escaped when built.
		);

		return;
	}

	printf(
		'<div class="form-field seomila-term-field"><label for="%1$s">%2$s</label>%3$s</div>',
		esc_attr( $id ),
		esc_html( $label ),
		$control_html // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Control HTML is escaped when built.
	);
};

$seomila_select = static function ( string $key, string $current, array $options ) use ( $seomila_group ): string {
	$html = sprintf(
		'<select id="%1$s" name="%2$s" class="regular-text">',
		esc_attr( 'seomila-term-' . $key ),
		esc_attr( $seomila_group . '[' . $key . ']' )
	);

	foreach ( $options as $value => $label ) {
		$value_string = \SeoMila\Core\Value::string( $value );
		$html        .= sprintf(
			'<option value="%1$s"%2$s>%3$s</option>',
			esc_attr( $value_string ),
			selected( $current, $value_string, false ),
			esc_html( \SeoMila\Core\Value::string( $label ) )
		);
	}

	return $html . '</select>';
};

$seomila_title_control = $seomila_nonce_html . sprintf(
	'<input type="text" id="%1$s" name="%2$s" value="%3$s" maxlength="200" class="regular-text" />',
	'seomila-term-title',
	esc_attr( $seomila_group . '[title]' ),
	esc_attr( \SeoMila\Core\Value::string( $values[ \SeoMila\Metadata\Fields::TITLE ] ?? '' ) )
);

$seomila_description_control = sprintf(
	'<textarea id="%1$s" name="%2$s" rows="3" maxlength="300" class="large-text">%3$s</textarea>',
	'seomila-term-description',
	esc_attr( $seomila_group . '[description]' ),
	esc_textarea( \SeoMila\Core\Value::string( $values[ \SeoMila\Metadata\Fields::DESCRIPTION ] ?? '' ) )
);

$seomila_canonical_control = sprintf(
	'<input type="url" id="%1$s" name="%2$s" value="%3$s" class="regular-text" autocomplete="off" />',
	'seomila-term-canonical',
	esc_attr( $seomila_group . '[canonical]' ),
	esc_attr( \SeoMila\Core\Value::string( $values[ \SeoMila\Metadata\Fields::CANONICAL ] ?? '' ) )
);

$seomila_robots_index_control = $seomila_select(
	'robots_index',
	\SeoMila\Core\Value::string( $values[ \SeoMila\Metadata\Fields::ROBOTS_INDEX ] ?? 'default' ),
	array(
		'default' => __( 'Default (inherit)', 'seomila' ),
		'index'   => __( 'index', 'seomila' ),
		'noindex' => __( 'noindex', 'seomila' ),
	)
);

$seomila_robots_follow_control = $seomila_select(
	'robots_follow',
	\SeoMila\Core\Value::string( $values[ \SeoMila\Metadata\Fields::ROBOTS_FOLLOW ] ?? 'default' ),
	array(
		'default'  => __( 'Default (inherit)', 'seomila' ),
		'follow'   => __( 'follow', 'seomila' ),
		'nofollow' => __( 'nofollow', 'seomila' ),
	)
);

ob_start();
?>
<div class="seomila-media-field" data-seomila-media>
	<input type="hidden" id="seomila-term-social-image" name="<?php echo esc_attr( $seomila_group . '[social_image]' ); ?>" value="<?php echo esc_attr( (string) $seomila_image_id ); ?>" data-seomila-media-input />
	<img class="seomila-media-preview<?php echo '' === (string) $seomila_image_url ? ' is-empty' : ''; ?>" src="<?php echo esc_url( (string) $seomila_image_url ); ?>" alt="" data-seomila-media-preview />
	<span class="seomila-media-state" data-seomila-media-state><?php echo esc_html( $seomila_image_id > 0 ? ( '' !== $seomila_image_title ? $seomila_image_title : __( 'Image selected', 'seomila' ) ) : __( 'No image selected', 'seomila' ) ); ?></span>
	<button type="button" class="button" data-seomila-media-select><?php echo esc_html__( 'Select image', 'seomila' ); ?></button>
	<button type="button" class="button-link seomila-media-remove" data-seomila-media-remove><?php echo esc_html__( 'Remove', 'seomila' ); ?></button>
</div>
<?php
$seomila_social_control = (string) ob_get_clean();
?>
<?php if ( ! $seomila_is_edit ) : ?>
	<div class="seomila-term-fields">
<?php endif; ?>
<?php if ( $seomila_is_edit ) : ?>
	<tr class="seomila-term-heading">
		<th scope="row"><h2><?php echo esc_html__( 'SeoMila SEO', 'seomila' ); ?></h2></th>
		<td></td>
	</tr>
<?php else : ?>
	<h2 class="seomila-term-heading"><?php echo esc_html__( 'SeoMila SEO', 'seomila' ); ?></h2>
<?php endif; ?>
<?php
$seomila_wrap_field(
	'title',
	__( 'SEO title', 'seomila' ),
	$seomila_title_control,
	__( 'Leave empty to use the term name through the title template.', 'seomila' )
);
$seomila_wrap_field(
	'description',
	__( 'Meta description', 'seomila' ),
	$seomila_description_control,
	__( 'Leave empty to use the term description or the configured fallback.', 'seomila' )
);
$seomila_wrap_field(
	'canonical',
	__( 'Canonical URL', 'seomila' ),
	$seomila_canonical_control,
	__( 'Leave empty to use the term archive URL.', 'seomila' )
);
$seomila_wrap_field(
	'robots_index',
	__( 'Robots: index', 'seomila' ),
	$seomila_robots_index_control,
	__( 'Default inherits the site rules. Choose “noindex” to keep this term archive out of search results; it is also excluded from the sitemap when that option is enabled.', 'seomila' )
);
$seomila_wrap_field(
	'robots_follow',
	__( 'Robots: follow', 'seomila' ),
	$seomila_robots_follow_control,
	__( 'Default inherits the site rules.', 'seomila' )
);
$seomila_wrap_field(
	'social_image',
	__( 'Social image', 'seomila' ),
	$seomila_social_control,
	__( 'Used when a term archive is shared. Falls back to the WooCommerce term image, then to the default social image from the settings.', 'seomila' )
);
?>
<?php if ( ! $seomila_is_edit ) : ?>
	</div>
<?php endif; ?>
