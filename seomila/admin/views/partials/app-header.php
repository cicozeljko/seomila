<?php
/**
 * SeoMila app header.
 *
 * @package SeoMila
 *
 * @var array{title?: string, description?: string, badges?: array<int, array{label: string, state: string}>, stats?: array<int, array{label: string, value: string}>, steps?: array<int, array{number: int, label: string, state: string}>, progress?: string} $seomila_app_header
 */

use SeoMila\Admin\Components;
use SeoMila\Core\Settings;

defined( 'ABSPATH' ) || exit;

$seomila_header = isset( $seomila_app_header ) && is_array( $seomila_app_header ) ? \SeoMila\Core\Value::map( $seomila_app_header ) : array();

if ( array() === $seomila_header && isset( $seomila_settings_header ) && is_array( $seomila_settings_header ) ) {
	$seomila_header = \SeoMila\Core\Value::map( $seomila_settings_header );
}

$seomila_header_title       = isset( $seomila_header['title'] ) ? \SeoMila\Core\Value::string( $seomila_header['title'] ) : '';
$seomila_header_description = isset( $seomila_header['description'] ) ? \SeoMila\Core\Value::string( $seomila_header['description'] ) : '';
$seomila_header_badges      = \SeoMila\Core\Value::stringRows( $seomila_header['badges'] ?? array() );
$seomila_header_stats       = \SeoMila\Core\Value::stringRows( $seomila_header['stats'] ?? array() );
$seomila_header_steps       = \SeoMila\Core\Value::stringRows( $seomila_header['steps'] ?? array() );
$seomila_header_progress    = isset( $seomila_header['progress'] ) ? trim( \SeoMila\Core\Value::string( $seomila_header['progress'] ) ) : '';

if ( '' === $seomila_header_title ) {
	$seomila_header_title = __( 'SeoMila', 'seomila' );
}

if ( array() === $seomila_header_stats ) {
	$seomila_mode = \SeoMila\Core\Value::string( Settings::get( 'output_mode', 'compatibility' ) );

	if ( 'active' === $seomila_mode ) {
		$seomila_mode_label = __( 'Active', 'seomila' );
	} elseif ( 'disabled' === $seomila_mode ) {
		$seomila_mode_label = __( 'Disabled', 'seomila' );
	} else {
		$seomila_mode_label = __( 'Compatibility', 'seomila' );
	}

	$seomila_header_stats = array(
		array(
			'label' => 'WordPress',
			'value' => (string) get_bloginfo( 'version' ),
		),
		array(
			'label' => 'PHP',
			'value' => PHP_VERSION,
		),
		array(
			'label' => __( 'Meta output', 'seomila' ),
			'value' => $seomila_mode_label,
		),
	);
}
?>
<header class="seomila-app-header">
	<div class="seomila-app-header__brand">
		<?php echo Components::logo( 46 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG brand mark. ?>
		<div class="seomila-app-header__text">
			<h1 class="seomila-app-header__title">
				<?php echo esc_html( $seomila_header_title ); ?>
				<span class="seomila-version">v<?php echo esc_html( SEOMILA_VERSION ); ?></span>
			</h1>
			<?php if ( '' !== $seomila_header_description ) : ?>
				<p class="seomila-app-header__subtitle"><?php echo esc_html( $seomila_header_description ); ?></p>
			<?php endif; ?>
			<?php if ( array() !== $seomila_header_steps ) : ?>
				<ol class="seomila-header-steps" aria-label="<?php echo esc_attr( '' !== $seomila_header_progress ? $seomila_header_progress : __( 'Setup wizard', 'seomila' ) ); ?>">
					<?php foreach ( $seomila_header_steps as $seomila_header_step ) : ?>
						<?php
						$seomila_step_number = $seomila_header_step['number'] ?? '0';
						$seomila_step_label  = $seomila_header_step['label'] ?? '';
						$seomila_step_state  = $seomila_header_step['state'] ?? 'pending';

						if ( ! in_array( $seomila_step_state, array( 'complete', 'active', 'pending' ), true ) ) {
							$seomila_step_state = 'pending';
						}
						?>
						<li class="seomila-header-step is-<?php echo esc_attr( $seomila_step_state ); ?>"<?php echo 'active' === $seomila_step_state ? ' aria-current="step"' : ''; ?>>
							<span class="seomila-header-step__number" aria-hidden="true">
								<?php
								if ( 'complete' === $seomila_step_state ) {
									echo Components::icon( 'check', 11 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
								} else {
									echo esc_html( $seomila_step_number );
								}
								?>
							</span>
							<span class="seomila-header-step__label"><?php echo esc_html( $seomila_step_label ); ?></span>
						</li>
					<?php endforeach; ?>
				</ol>
			<?php endif; ?>
		</div>
	</div>
	<div class="seomila-app-header__stats">
		<?php foreach ( $seomila_header_stats as $seomila_stat ) : ?>
			<div class="seomila-app-stat">
				<span class="seomila-app-stat__label"><?php echo esc_html( $seomila_stat['label'] ?? '' ); ?></span>
				<span class="seomila-app-stat__value"><?php echo esc_html( $seomila_stat['value'] ?? '' ); ?></span>
			</div>
		<?php endforeach; ?>
	</div>
</header>
<?php if ( array() !== $seomila_header_badges ) : ?>
	<div class="seomila-badges seomila-badges--page">
		<?php foreach ( $seomila_header_badges as $seomila_badge ) : ?>
			<?php echo Components::badge( $seomila_badge['label'] ?? '', $seomila_badge['state'] ?? 'off' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
		<?php endforeach; ?>
	</div>
<?php endif; ?>

<?php include SEOMILA_DIR . 'admin/views/partials/ui-feedback.php'; ?>
