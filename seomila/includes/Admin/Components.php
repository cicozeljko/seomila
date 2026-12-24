<?php
/**
 * Reusable admin UI components.
 *
 * @package SeoMila
 */

namespace SeoMila\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Small rendering helpers shared by SeoMila administration screens.
 *
 * All methods return escaped HTML strings so views and Settings API callbacks
 * use the same design-system markup and escaping rules. The visual language
 * follows the Mila WP Reset admin system: teal / amber palette, app shell,
 * inline SVG icons, soft cards, compact pills and custom switches.
 */
final class Components {

	/**
	 * Inline SVG icon definitions (inner markup only, 24x24 viewBox).
	 *
	 * @return array<string, string>
	 */
	private static function icons(): array {
		return array(
			'overview'  => '<rect x="3" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="3" width="7.5" height="7.5" rx="1.6"/><rect x="3" y="13.5" width="7.5" height="7.5" rx="1.6"/><rect x="13.5" y="13.5" width="7.5" height="7.5" rx="1.6"/>',
			'content'   => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/><path d="M9 12h6"/><path d="M9 16h6"/>',
			'share'     => '<circle cx="18" cy="5.5" r="2.2"/><circle cx="6" cy="12" r="2.2"/><circle cx="18" cy="18.5" r="2.2"/><path d="m8 11 7.8-4.4"/><path d="m8 13 7.8 4.4"/>',
			'ai'        => '<path d="M12 3.5 13.8 9l5.7 1.8-5.7 1.8L12 18l-1.8-5.4L4.5 10.8 10.2 9 12 3.5Z"/><path d="M18.5 16.5 19.2 18.4l1.9.7-1.9.7-.7 1.9-.7-1.9-1.9-.7 1.9-.7.7-1.9Z"/>',
			'settings'  => '<line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="8" cy="18" r="2"/>',
			'help'      => '<circle cx="12" cy="12" r="9"/><path d="M9.6 9.2a2.5 2.5 0 1 1 3.7 2.2c-.8.5-1.3 1-1.3 2"/><path d="M12 17h.01"/>',
			'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
			'warning'   => '<path d="M12 4 3 20h18L12 4Z"/><path d="M12 10v4"/><path d="M12 17h.01"/>',
			'check'     => '<polyline points="5 12.5 10 17.5 19 7"/>',
			'chevron'   => '<polyline points="6 9 12 15 18 9"/>',
			'external'  => '<path d="M13 5h6v6"/><path d="M19 5 10 14"/><path d="M19 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V7a2 2 0 0 1 2-2h4"/>',
			'shield'    => '<path d="M12 3 4.5 6v5.5c0 4.5 3 7.9 7.5 9.5 4.5-1.6 7.5-5 7.5-9.5V6L12 3Z"/><polyline points="8.5 12 11 14.5 15.5 9.5"/>',
			'search'    => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/>',
			'image'     => '<rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9.5" r="1.6"/><path d="m21 15-5-5L5 20"/>',
			'link'      => '<path d="M10 13a5 5 0 0 0 7.1 0l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1 0l-2 2A5 5 0 0 0 12 20l1.1-1.1"/>',
			'chart'     => '<path d="M4 20V10"/><path d="M10 20V4"/><path d="M16 20v-7"/><path d="M22 20H2"/>',
			'copy'      => '<rect x="8" y="8" width="11" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h2"/>',
			'trash'     => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6 7l1 13h10l1-13"/><path d="M10 11v5"/><path d="M14 11v5"/>',
			'eye'       => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/>',
			'layers'    => '<path d="M12 3 3 8l9 5 9-5-9-5Z"/><path d="m3 12.5 9 5 9-5"/><path d="m3 17 9 5 9-5"/>',
			'sitemap'   => '<rect x="9" y="3" width="6" height="5" rx="1.2"/><rect x="3" y="16" width="6" height="5" rx="1.2"/><rect x="15" y="16" width="6" height="5" rx="1.2"/><path d="M12 8v4"/><path d="M6 16v-4h12v4"/>',
			'schema'    => '<path d="M12 3 3 7.5 12 12l9-4.5L12 3Z"/><path d="M3 12.5 12 17l9-4.5"/><path d="M3 17.5 12 22l9-4.5"/>',
			'robot'     => '<rect x="4" y="8" width="16" height="11" rx="3"/><path d="M12 4v4"/><circle cx="12" cy="3" r="1"/><circle cx="9" cy="13" r="1.2"/><circle cx="15" cy="13" r="1.2"/><path d="M9 16.5h6"/>',
			'gauge'     => '<path d="M4.5 18a8 8 0 1 1 15 0"/><path d="m12 13 3.8-3.8"/><circle cx="12" cy="13" r="1.4"/>',
			'book'      => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5v-15Z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5Z"/>',
			'file'      => '<path d="M6 3h8l4 4v14H6V3Z"/><path d="M14 3v4h4"/>',
			'wrench'    => '<path d="M5 19l7.2-7.2"/><path d="M14 5a4.6 4.6 0 0 0 5 5l-7.4 7.4a2.1 2.1 0 0 1-3-3L16 7"/>',
			'redirects' => '<path d="M4 7h11a4 4 0 0 1 4 4v1"/><polyline points="16 9 19 12 22 9"/><path d="M20 17H9a4 4 0 0 1-4-4v-1"/><polyline points="8 15 5 12 2 15"/>',
		);
	}

	/**
	 * Output an inline SVG icon.
	 *
	 * @param string $name Icon name.
	 * @param int    $size Pixel size.
	 * @return string
	 */
	public static function icon( string $name, int $size = 18 ): string {
		$icons = self::icons();
		$name  = isset( $icons[ $name ] ) ? $name : 'info';
		$inner = $icons[ $name ];

		return sprintf(
			'<svg class="seomila-icon seomila-icon--%1$s" width="%2$d" height="%2$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
			esc_attr( $name ),
			(int) $size,
			$inner // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup from the icon map above.
		);
	}

	/**
	 * SeoMila brand mark (teal gradient tile with search / ranking glyph).
	 *
	 * @param int $size Pixel size.
	 * @return string
	 */
	public static function logo( int $size = 46 ): string {
		$size = (int) $size;

		return '<svg class="seomila-logo" width="' . esc_attr( (string) $size ) . '" height="' . esc_attr( (string) $size ) . '" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false">'
			. '<defs><linearGradient id="seomila-logo-gradient" x1="4" y1="4" x2="44" y2="44" gradientUnits="userSpaceOnUse"><stop offset="0" stop-color="#12b5a5"/><stop offset="1" stop-color="#0a5d78"/></linearGradient></defs>'
			. '<rect x="2" y="2" width="44" height="44" rx="13" fill="url(#seomila-logo-gradient)"/>'
			. '<circle cx="21.5" cy="21.5" r="10" stroke="#ffffff" stroke-width="3"/>'
			. '<path d="M29 29 37.5 37.5" stroke="#ffffff" stroke-width="3" stroke-linecap="round"/>'
			. '<path d="M17.5 25v-4M21.5 25v-7.5M25.5 25v-2.5" stroke="#fdebd3" stroke-width="2.6" stroke-linecap="round"/>'
			. '<circle cx="36" cy="14" r="3" fill="#fdebd3"/>'
			. '</svg>';
	}

	/**
	 * Status badge.
	 *
	 * @param string $label Badge label.
	 * @param string $state good|warn|critical|info|off.
	 * @return string
	 */
	public static function badge( string $label, string $state = 'off' ): string {
		$allowed = array( 'good', 'warn', 'critical', 'info', 'off' );
		$state   = in_array( $state, $allowed, true ) ? $state : 'off';

		return sprintf(
			'<span class="seomila-badge seomila-badge--%1$s">%2$s</span>',
			esc_attr( $state ),
			esc_html( $label )
		);
	}

	/**
	 * Admin notice block.
	 *
	 * @param string $message Message text.
	 * @param string $type    info|success|warn|error.
	 * @return string
	 */
	public static function notice( string $message, string $type = 'info' ): string {
		$allowed = array( 'info', 'success', 'warn', 'error' );
		$type    = in_array( $type, $allowed, true ) ? $type : 'info';
		$icon    = 'error' === $type ? 'warning' : ( 'warn' === $type ? 'warning' : ( 'success' === $type ? 'check' : 'info' ) );

		return sprintf(
			'<div class="seomila-alert seomila-alert--%1$s" role="status"><span class="seomila-alert__icon">%2$s</span><p>%3$s</p></div>',
			esc_attr( $type ),
			self::icon( $icon, 18 ),
			esc_html( $message )
		);
	}

	/**
	 * Empty-state block.
	 *
	 * @param string $title   Title.
	 * @param string $message Message.
	 * @return string
	 */
	public static function emptyState( string $title, string $message ): string {
		return sprintf(
			'<div class="seomila-empty-state"><span class="seomila-empty-state__icon">%1$s</span><p class="seomila-empty-state__title">%2$s</p><p class="seomila-muted">%3$s</p></div>',
			self::icon( 'info', 22 ),
			esc_html( $title ),
			esc_html( $message )
		);
	}

	/**
	 * Text input.
	 *
	 * @param string $id    Element ID.
	 * @param string $name  Field name.
	 * @param string $value Current value.
	 * @param string $type  HTML input type.
	 * @return string
	 */
	public static function inputText( string $id, string $name, string $value, string $type = 'text' ): string {
		return sprintf(
			'<input type="%1$s" id="%2$s" name="%3$s" value="%4$s" class="seomila-input regular-text" />',
			esc_attr( $type ),
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value )
		);
	}

	/**
	 * Textarea input.
	 *
	 * @param string $id    Element ID.
	 * @param string $name  Field name.
	 * @param string $value Current value.
	 * @param int    $rows  Rows.
	 * @return string
	 */
	public static function inputTextarea( string $id, string $name, string $value, int $rows = 3 ): string {
		return sprintf(
			'<textarea id="%1$s" name="%2$s" rows="%3$d" class="seomila-textarea large-text">%4$s</textarea>',
			esc_attr( $id ),
			esc_attr( $name ),
			(int) $rows,
			esc_textarea( $value )
		);
	}

	/**
	 * Select input.
	 *
	 * @param string                $id      Element ID.
	 * @param string                $name    Field name.
	 * @param string                $current Current value.
	 * @param array<string, string> $options Value => label.
	 * @return string
	 */
	public static function inputSelect( string $id, string $name, string $current, array $options ): string {
		$html = sprintf(
			'<select id="%1$s" name="%2$s" class="seomila-select">',
			esc_attr( $id ),
			esc_attr( $name )
		);

		foreach ( $options as $value => $label ) {
			$html .= sprintf(
				'<option value="%1$s"%2$s>%3$s</option>',
				esc_attr( (string) $value ),
				selected( $current, (string) $value, false ),
				esc_html( (string) $label )
			);
		}

		return $html . '</select>';
	}

	/**
	 * Radio group.
	 *
	 * @param string                $name    Field name.
	 * @param string                $current Current value.
	 * @param array<string, string> $options Value => label.
	 * @return string
	 */
	public static function inputRadios( string $name, string $current, array $options ): string {
		$html = '<fieldset class="seomila-radio-stack">';

		foreach ( $options as $value => $label ) {
			$html .= sprintf(
				'<label class="seomila-radio-row"><input type="radio" class="seomila-radio" name="%1$s" value="%2$s"%3$s /><span>%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( (string) $value ),
				checked( $current, (string) $value, false ),
				esc_html( (string) $label )
			);
		}

		return $html . '</fieldset>';
	}

	/**
	 * Toggle switch with hidden zero fallback.
	 *
	 * @param string $id      Element ID.
	 * @param string $name    Field name.
	 * @param bool   $checked Checked state.
	 * @param string $label   Label.
	 * @return string
	 */
	public static function toggle( string $id, string $name, bool $checked, string $label ): string {
		$hidden = sprintf( '<input type="hidden" name="%1$s" value="0" />', esc_attr( $name ) );
		$input  = sprintf(
			'<label class="seomila-switch-row" for="%1$s"><input type="checkbox" class="seomila-switch" id="%1$s" name="%2$s" value="1"%3$s /><span class="seomila-switch-row__text"><strong>%4$s</strong></span></label>',
			esc_attr( $id ),
			esc_attr( $name ),
			checked( $checked, true, false ),
			esc_html( $label )
		);

		return $hidden . $input;
	}

	/**
	 * Media library picker field.
	 *
	 * @param string $id      Input ID.
	 * @param string $name    Input name.
	 * @param int    $id_value Attachment ID.
	 * @param string $url     Preview URL.
	 * @param string $title   Attachment title/state.
	 * @return string
	 */
	public static function mediaPicker( string $id, string $name, int $id_value, string $url, string $title ): string {
		$state = $id_value > 0
			? ( '' !== $title ? $title : __( 'Image selected', 'seomila' ) )
			: __( 'No image selected', 'seomila' );

		$html  = '<div class="seomila-media-field" data-seomila-media>';
		$html .= sprintf(
			'<input type="hidden" id="%1$s" name="%2$s" value="%3$s" data-seomila-media-input />',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( (string) $id_value )
		);
		$html .= '<div class="seomila-media-field__preview">';
		$html .= sprintf(
			'<img class="seomila-media-preview%1$s" src="%2$s" alt="" data-seomila-media-preview />',
			'' === $url ? ' is-empty' : '',
			esc_url( $url )
		);
		$html .= '<span class="seomila-media-state" data-seomila-media-state>' . esc_html( $state ) . '</span>';
		$html .= '</div>';
		$html .= '<div class="seomila-media-field__actions">';
		$html .= '<button type="button" class="seomila-btn seomila-btn--ghost seomila-btn--sm" data-seomila-media-select>' . self::icon( 'image', 15 ) . '<span>' . esc_html__( 'Select image', 'seomila' ) . '</span></button>';
		$html .= '<button type="button" class="seomila-btn seomila-btn--ghost-danger seomila-btn--sm" data-seomila-media-remove>' . self::icon( 'trash', 15 ) . '<span>' . esc_html__( 'Remove', 'seomila' ) . '</span></button>';
		$html .= '</div>';
		$html .= '</div>';

		return $html;
	}

	/**
	 * Tooltip span.
	 *
	 * @param string $text  Tooltip text.
	 * @param string $label Visible label.
	 * @return string
	 */
	public static function tooltip( string $text, string $label = '?' ): string {
		return sprintf(
			'<span class="seomila-tooltip" tabindex="0" role="note" aria-label="%1$s" data-tip="%1$s">%2$s</span>',
			esc_attr( $text ),
			esc_html( $label )
		);
	}
}
