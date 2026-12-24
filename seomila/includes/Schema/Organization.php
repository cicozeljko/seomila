<?php
/**
 * Organization node.
 *
 * @package SeoMila
 */

namespace SeoMila\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the Organization node from the identity settings.
 */
final class Organization {

	/**
	 * Build the node.
	 *
	 * @param array<string, mixed> $settings Plugin settings.
	 * @return array<string, mixed>|null Null when no organisation name is set.
	 */
	public static function build( array $settings ): ?array {
		$name = trim( \SeoMila\Core\Value::string( $settings['organization_name'] ?? '' ) );

		if ( '' === $name ) {
			return null;
		}

		$home = home_url( '/' );

		$node = array(
			'@type' => \SeoMila\Core\Value::string( $settings['organization_type'] ?? 'Organization' ),
			'@id'   => $home . '#organization',
			'name'  => $name,
			'url'   => self::url( \SeoMila\Core\Value::string( $settings['organization_url'] ?? '' ), $home ),
		);

		$logo = self::logo( \SeoMila\Core\Value::int( $settings['organization_logo'] ?? 0 ) );

		if ( array() !== $logo ) {
			$node['logo'] = $logo;
		}

		return $node;
	}

	/**
	 * Organization URL, falling back to the site URL.
	 *
	 * @param string $url  Configured URL.
	 * @param string $home Site home URL.
	 * @return string
	 */
	private static function url( string $url, string $home ): string {
		return '' === $url ? $home : $url;
	}

	/**
	 * Logo as an ImageObject, when a real image attachment exists.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, mixed>
	 */
	private static function logo( int $attachment_id ): array {
		if ( $attachment_id <= 0 || ! wp_attachment_is_image( $attachment_id ) ) {
			return array();
		}

		$url = wp_get_attachment_image_url( $attachment_id, 'full' );

		if ( ! is_string( $url ) || '' === $url ) {
			return array();
		}

		$logo = array(
			'@type' => 'ImageObject',
			'url'   => $url,
		);

		$meta = wp_get_attachment_metadata( $attachment_id );

		if ( is_array( $meta ) && isset( $meta['width'], $meta['height'] ) ) {
			$logo['width']  = (int) $meta['width'];
			$logo['height'] = (int) $meta['height'];
		}

		return $logo;
	}
}
