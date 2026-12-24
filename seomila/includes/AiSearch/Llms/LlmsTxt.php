<?php
/**
 * Llms.txt generation.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Llms;

use SeoMila\AiSearch\AiSettings;
use SeoMila\AiSearch\Cache;
use SeoMila\AiSearch\Crawler\Probe;
use SeoMila\Core\Loader;
use SeoMila\Metadata\Fields;
use SeoMila\Metadata\TermFields;
use SeoMila\Metadata\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Generates and serves an optional llms.txt file through a virtual route.
 *
 * The file is a plain-text proposal, not a ranking factor. Only public content
 * is listed; nothing is written to disk.
 */
final class LlmsTxt {

	/**
	 * Query variable used by the virtual route.
	 */
	public const QUERY_VAR = 'seomila_llms';

	/**
	 * Option holding the generated file.
	 */
	public const OPTION = 'seomila_ai_llms';

	/**
	 * Maximum entries per section.
	 */
	private const MAX_ITEMS = 50;

	/**
	 * Queue the route.
	 *
	 * @param Loader $loader Hook registry.
	 * @return void
	 */
	public function register( Loader $loader ): void {
		$loader->addAction( 'init', array( self::class, 'registerRoute' ) );
		$loader->addFilter( 'query_vars', array( self::class, 'queryVars' ) );
		$loader->addAction( 'template_redirect', array( self::class, 'serve' ), 0 );
	}

	/**
	 * Add the rewrite rule.
	 *
	 * @return void
	 */
	public static function registerRoute(): void {
		add_rewrite_rule( '^llms\.txt$', 'index.php?' . self::QUERY_VAR . '=1', 'top' );
	}

	/**
	 * Register the query variable.
	 *
	 * @param string[] $vars Public query variables.
	 * @return string[]
	 */
	public static function queryVars( array $vars ): array {
		$vars[] = self::QUERY_VAR;

		return $vars;
	}

	/**
	 * Whether generation is enabled.
	 *
	 * @return bool
	 */
	public static function isEnabled(): bool {
		return (bool) AiSettings::get( 'llms_enabled', false ) && (bool) get_option( 'blog_public' );
	}

	/**
	 * Canonical URL of the file.
	 *
	 * @return string
	 */
	public static function url(): string {
		return home_url( '/llms.txt' );
	}

	/**
	 * Serve the file or a 404.
	 *
	 * @return void
	 */
	public static function serve(): void {
		if ( '1' !== \SeoMila\Core\Value::string( get_query_var( self::QUERY_VAR ) ) ) {
			return;
		}

		if ( ! self::isEnabled() ) {
			global $wp_query;

			if ( $wp_query instanceof \WP_Query ) {
				$wp_query->set_404();
			}

			status_header( 404 );
			nocache_headers();

			return;
		}

		$text = self::text();

		header( 'Content-Type: text/plain; charset=UTF-8' );
		header( 'X-Robots-Tag: noindex' );
		header( 'Cache-Control: public, max-age=3600' );
		echo $text; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- plain text, escaped at generation.

		exit;
	}

	/**
	 * Generated text, stored only when explicitly requested or when missing in admin.
	 *
	 * @param bool $persist Store generated text when the option is empty.
	 * @return string
	 */
	public static function text( bool $persist = false ): string {
		$stored = get_option( self::OPTION, array() );
		$text   = is_array( $stored ) && isset( $stored['text'] ) ? \SeoMila\Core\Value::string( $stored['text'] ) : '';

		if ( '' === trim( $text ) ) {
			$text = self::generate();

			if ( $persist ) {
				self::store( $text );
			}
		}

		return $text;
	}

	/**
	 * Generate the file and store it.
	 *
	 * @return string
	 */
	public static function generate(): string {
		$settings = \SeoMila\Core\Settings::all();
		$ai       = AiSettings::all();

		$site_name   = trim( \SeoMila\Core\Value::string( $settings['site_name'] ?? '' ) );
		$name        = '' !== $site_name ? $site_name : (string) get_bloginfo( 'name' );
		$description = trim( (string) get_bloginfo( 'description' ) );
		$selected    = is_array( $ai['llms_pages'] ?? null ) ? $ai['llms_pages'] : array();

		$sections = array(
			'Main pages'                  => self::mainPages(),
			'Categories'                  => self::categories(),
			'Documentation and resources' => self::resources( array_map( array( \SeoMila\Core\Value::class, 'absint' ), $selected ) ),
			'Products'                    => self::products(),
		);

		return self::render( $name, $description, $sections );
	}

	/**
	 * Store generated text.
	 *
	 * @param string $text Text.
	 * @return void
	 */
	public static function store( string $text ): void {
		update_option(
			self::OPTION,
			array(
				'text' => $text,
				'time' => time(),
				'hash' => md5( $text ),
			),
			false
		);
	}

	/**
	 * Describe the stored file.
	 *
	 * @return array{time: int, size: int, hash: string}
	 */
	public static function stored(): array {
		$stored = get_option( self::OPTION, array() );
		$text   = is_array( $stored ) && isset( $stored['text'] ) ? \SeoMila\Core\Value::string( $stored['text'] ) : '';

		return array(
			'time' => is_array( $stored ) ? \SeoMila\Core\Value::int( $stored['time'] ?? 0 ) : 0,
			'size' => strlen( $text ),
			'hash' => is_array( $stored ) && isset( $stored['hash'] ) ? \SeoMila\Core\Value::string( $stored['hash'] ) : '',
		);
	}

	/**
	 * Build the markdown text.
	 *
	 * @param string                                                       $name        Site name.
	 * @param string                                                       $description Site description.
	 * @param array<string, array<int, array{title: string, url: string}>> $sections Sections.
	 * @return string
	 */
	public static function render( string $name, string $description, array $sections ): string {
		$lines   = array();
		$lines[] = '# ' . self::sanitizeLine( $name );

		if ( '' !== trim( $description ) ) {
			$lines[] = '> ' . self::sanitizeLine( $description );
		}

		$lines[] = '';

		foreach ( $sections as $heading => $items ) {
			$items = array_slice( $items, 0, self::MAX_ITEMS );

			if ( array() === $items ) {
				continue;
			}

			$lines[] = '## ' . self::sanitizeLine( (string) $heading );
			$lines[] = '';

			foreach ( $items as $item ) {
				$lines[] = '- [' . self::sanitizeLine( (string) $item['title'] ) . '](' . esc_url_raw( (string) $item['url'] ) . ')';
			}

			$lines[] = '';
		}

		return trim( implode( "\n", $lines ) ) . "\n";
	}

	/**
	 * Main pages: front page, posts page and published pages.
	 *
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function mainPages(): array {
		$items = array();

		$front = \SeoMila\Core\Value::int( get_option( 'page_on_front' ) );

		if ( $front > 0 ) {
			$item = self::pageItem( $front );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		$blog = \SeoMila\Core\Value::int( get_option( 'page_for_posts' ) );

		if ( $blog > 0 ) {
			$item = self::pageItem( $blog );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		$pages = get_posts(
			array(
				'numberposts' => self::MAX_ITEMS,
				'post_type'   => 'page',
				'post_status' => 'publish',
				'orderby'     => 'menu_order title',
				'order'       => 'ASC',
			)
		);

		foreach ( $pages as $page ) {
			$item = self::postItem( $page );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		return self::uniqueItems( $items );
	}

	/**
	 * Public categories.
	 *
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function categories(): array {
		$items = array();

		$categories = get_categories(
			array(
				'hide_empty' => true,
				'number'     => self::MAX_ITEMS,
				'orderby'    => 'count',
				'order'      => 'DESC',
			)
		);

		foreach ( $categories as $category ) {
			if ( 'noindex' === \SeoMila\Core\Value::string( TermFields::value( (int) $category->term_id, Fields::ROBOTS_INDEX ) ) ) {
				continue;
			}

			$link = get_category_link( $category );

			if ( is_string( $link ) && '' !== $link ) {
				$items[] = array(
					'title' => (string) $category->name,
					'url'   => $link,
				);
			}
		}

		return $items;
	}

	/**
	 * Documentation pages: the configured selection plus documentation-like slugs.
	 *
	 * @param int[] $selected Selected page ids.
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function resources( array $selected ): array {
		$items = array();

		$pages = get_posts(
			array(
				'numberposts' => self::MAX_ITEMS,
				'post_type'   => 'page',
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		foreach ( $pages as $page ) {
			$matches     = (bool) preg_match( '/(docs?|documentation|guide|help|faq|uputstvo|vodič)/iu', (string) $page->post_name );
			$is_selected = in_array( (int) $page->ID, array_map( 'absint', $selected ), true );

			if ( ! $matches && ! $is_selected ) {
				continue;
			}

			$item = self::postItem( $page );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Public products, when the post type exists.
	 *
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function products(): array {
		if ( ! post_type_exists( 'product' ) || ! is_post_type_viewable( 'product' ) ) {
			return array();
		}

		$items = array();

		$products = get_posts(
			array(
				'numberposts' => self::MAX_ITEMS,
				'post_type'   => 'product',
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		foreach ( $products as $product ) {
			$item = self::postItem( $product );

			if ( null !== $item ) {
				$items[] = $item;
			}
		}

		return $items;
	}

	/**
	 * Public item from a page id, or null when it must be excluded.
	 *
	 * @param int $page_id Page id.
	 * @return array{title: string, url: string}|null
	 */
	private static function pageItem( int $page_id ): ?array {
		$page = get_post( $page_id );

		if ( ! $page instanceof \WP_Post ) {
			return null;
		}

		return self::postItem( $page );
	}

	/**
	 * Public item from a post, or null when it must be excluded.
	 *
	 * @param \WP_Post $post Post.
	 * @return array{title: string, url: string}|null
	 */
	private static function postItem( \WP_Post $post ): ?array {
		if ( 'publish' !== $post->post_status || '' !== (string) $post->post_password ) {
			return null;
		}

		if ( 'noindex' === \SeoMila\Core\Value::string( Fields::value( (int) $post->ID, Fields::ROBOTS_INDEX ) ) ) {
			return null;
		}

		$permission = get_post_status_object( $post->post_status );

		if ( is_object( $permission ) && ! empty( $permission->private ) ) {
			return null;
		}

		$url = get_permalink( $post );

		if ( ! is_string( $url ) || '' === $url ) {
			return null;
		}

		return array(
			'title' => trim( get_the_title( $post ) ),
			'url'   => $url,
		);
	}

	/**
	 * Remove duplicate or empty items.
	 *
	 * @param array<int, array{title: string, url: string}> $items Items.
	 * @return array<int, array{title: string, url: string}>
	 */
	private static function uniqueItems( array $items ): array {
		$seen  = array();
		$clean = array();

		foreach ( $items as $item ) {
			$url = (string) $item['url'];

			if ( '' === $url || isset( $seen[ $url ] ) || '' === trim( (string) $item['title'] ) ) {
				continue;
			}

			$seen[ $url ] = true;
			$clean[]      = $item;
		}

		return $clean;
	}

	/**
	 * One line, without markdown control characters.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private static function sanitizeLine( string $value ): string {
		$value = Text::plain( $value );
		$value = str_replace( array( '[', ']', '(', ')', '`' ), '', $value );

		return trim( $value );
	}

	/**
	 * Probe the file availability.
	 *
	 * @param callable|null $fetcher Optional fetcher, for tests.
	 * @param bool          $force   Ignore the cache.
	 * @return array<string, mixed>
	 */
	public static function probe( ?callable $fetcher = null, bool $force = false ): array {
		if ( ! $force ) {
			$cached = Cache::get( 'llms_probe' );

			if ( is_array( $cached ) ) {
				return \SeoMila\Core\Value::map( $cached );
			}
		}

		$fetcher = is_callable( $fetcher ) ? $fetcher : array( Probe::class, 'get' );

		$response = $fetcher(
			self::url(),
			array(
				'timeout'    => 5,
				'user_agent' => 'SeoMila-LlmsProbe/' . SEOMILA_VERSION,
			)
		);

		$headers = is_array( $response ) && is_array( $response['headers'] ?? null ) ? $response['headers'] : array();

		$data = array(
			'url'          => self::url(),
			'status'       => is_array( $response ) ? \SeoMila\Core\Value::int( $response['status'] ?? 0 ) : 0,
			'content_type' => \SeoMila\Core\Value::string( $headers['content-type'] ?? '' ),
			'bytes'        => is_array( $response ) ? strlen( \SeoMila\Core\Value::string( $response['body'] ?? '' ) ) : 0,
			'time'         => time(),
		);

		Cache::set( 'llms_probe', $data, HOUR_IN_SECONDS );

		return $data;
	}
}
