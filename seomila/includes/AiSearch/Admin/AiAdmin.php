<?php
/**
 * AI Search admin screens.
 *
 * @package SeoMila
 */

namespace SeoMila\AiSearch\Admin;

use SeoMila\AiSearch\AiSettings;
use SeoMila\AiSearch\Analysis;
use SeoMila\AiSearch\Cache;
use SeoMila\AiSearch\Content\Html;
use SeoMila\AiSearch\Content\SourceChecker;
use SeoMila\AiSearch\Crawler\CrawlerChecker;
use SeoMila\AiSearch\Crawler\Probe;
use SeoMila\AiSearch\Llms\LlmsTxt;
use SeoMila\AiSearch\Visibility\VisibilityStore;
use SeoMila\AiSearch\Recommendations;
use SeoMila\AiSearch\Scoring;
use SeoMila\Core\Loader;
use SeoMila\Core\Settings;
use SeoMila\Security\Permissions;
use SeoMila\Security\Sanitization;

defined( 'ABSPATH' ) || exit;

/**
 * Menu, pages, assets and state-changing actions of the AI Search module.
 */
final class AiAdmin {

	/**
	 * Main menu slug.
	 */
	public const MENU = 'seomila-ai';

	/**
	 * Recommendations page slug.
	 */
	public const RECOMMENDATIONS = 'seomila-ai-recommendations';

	/**
	 * Hook registry.
	 *
	 * @var Loader
	 */
	private $loader;

	/**
	 * Hook suffixes of the module screens.
	 *
	 * @var string[]
	 */
	private $screens = array();

	/**
	 * Constructor.
	 *
	 * @param Loader $loader Hook registry.
	 */
	public function __construct( Loader $loader ) {
		$this->loader = $loader;
	}

	/**
	 * Queue hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		$this->loader->addAction( 'admin_menu', array( $this, 'menu' ), 11 );
		$this->loader->addAction( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		$this->loader->addFilter( 'parent_file', array( $this, 'filterParentFile' ) );
		$this->loader->addFilter( 'submenu_file', array( $this, 'filterSubmenuFile' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_recompute', array( $this, 'recompute' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_crawl_run', array( $this, 'runCrawl' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_select_post', array( $this, 'selectPost' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_link_check', array( $this, 'checkLinks' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_llms_save', array( $this, 'saveLlms' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_llms_generate', array( $this, 'generateLlms' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_llms_probe', array( $this, 'probeLlms' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_visibility_add', array( $this, 'addVisibility' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_visibility_delete', array( $this, 'deleteVisibility' ) );
		$this->loader->addAction( 'admin_post_seomila_ai_recommendation', array( $this, 'updateRecommendation' ) );
	}

	/**
	 * Add the menu and its pages.
	 *
	 * @return void
	 */
	public function menu(): void {
		$this->addScreen(
			add_submenu_page(
				'seomila',
				__( 'AI Search', 'seomila' ),
				__( 'AI Search', 'seomila' ),
				Permissions::MANAGE_SETTINGS,
				self::MENU,
				array( $this, 'renderDashboard' )
			)
		);

		$pages = array(
			'seomila-ai-crawlers'   => array( __( 'Crawler Checker', 'seomila' ), 'renderCrawlers' ),
			'seomila-ai-content'    => array( __( 'Content Analyzer', 'seomila' ), 'renderContent' ),
			'seomila-ai-answers'    => array( __( 'Answer Optimization', 'seomila' ), 'renderAnswers' ),
			'seomila-ai-entities'   => array( __( 'Entity Analysis', 'seomila' ), 'renderEntities' ),
			'seomila-ai-sources'    => array( __( 'Source & Citations', 'seomila' ), 'renderSources' ),
			'seomila-ai-schema'     => array( __( 'Schema Validator', 'seomila' ), 'renderSchema' ),
			'seomila-ai-llms'       => array( __( 'llms.txt', 'seomila' ), 'renderLlms' ),
			'seomila-ai-visibility' => array( __( 'AI Visibility Monitor', 'seomila' ), 'renderVisibility' ),
			self::RECOMMENDATIONS   => array( __( 'Recommendations', 'seomila' ), 'renderRecommendations' ),
		);

		foreach ( $pages as $slug => $page ) {
			// Registered without a parent menu so the page is reachable by URL
			// and tabs while staying out of the sidebar.
			$this->addScreen(
				add_submenu_page(
					'',
					$page[0],
					$page[0],
					Permissions::MANAGE_SETTINGS,
					$slug,
					array( $this, $page[1] )
				)
			);
		}
	}

	/**
	 * Record a registered admin screen hook suffix.
	 *
	 * @param string|false $hook Hook suffix returned by WordPress.
	 * @return void
	 */
	private function addScreen( $hook ): void {
		if ( is_string( $hook ) ) {
			$this->screens[] = $hook;
		}
	}

	/**
	 * Keep the SeoMila top level menu open on AI tabs.
	 *
	 * @param string $parent_file Current parent file.
	 * @return string
	 */
	public function filterParentFile( $parent_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( array_key_exists( $page, self::tabs() ) ) {
			return 'seomila';
		}

		return $parent_file;
	}

	/**
	 * Highlight the AI Search Optimization menu item for every AI tab.
	 *
	 * @param string $submenu_file Current submenu file.
	 * @return string
	 */
	public function filterSubmenuFile( $submenu_file ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only current screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';

		if ( array_key_exists( $page, self::tabs() ) ) {
			return self::MENU;
		}

		return $submenu_file;
	}

	/**
	 * Visible AI Search Optimization tabs.
	 *
	 * @return array<string, string>
	 */
	public static function tabs(): array {
		return array(
			self::MENU              => __( 'Dashboard', 'seomila' ),
			'seomila-ai-crawlers'   => __( 'Crawler Checker', 'seomila' ),
			'seomila-ai-content'    => __( 'Content Analyzer', 'seomila' ),
			'seomila-ai-answers'    => __( 'Answer Optimization', 'seomila' ),
			'seomila-ai-entities'   => __( 'Entity Analysis', 'seomila' ),
			'seomila-ai-sources'    => __( 'Source & Citations', 'seomila' ),
			'seomila-ai-schema'     => __( 'Schema Validator', 'seomila' ),
			'seomila-ai-llms'       => __( 'llms.txt', 'seomila' ),
			'seomila-ai-visibility' => __( 'AI Visibility Monitor', 'seomila' ),
			self::RECOMMENDATIONS   => __( 'Recommendations', 'seomila' ),
		);
	}

	/**
	 * Load module styles only on module screens.
	 *
	 * @param string $hook_suffix Current admin page.
	 * @return void
	 */
	public function assets( string $hook_suffix ): void {
		if ( ! in_array( $hook_suffix, $this->screens, true ) ) {
			return;
		}

		if ( ! Permissions::canManageSettings() ) {
			return;
		}

		wp_enqueue_style( 'seomila-admin', SEOMILA_URL . 'admin/css/admin.css', array(), \SeoMila\Admin\Assets::version() );
	}

	/**
	 * Render the dashboard.
	 *
	 * @return void
	 */
	public function renderDashboard(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/dashboard.php';
	}

	/**
	 * Render the crawler checker page.
	 *
	 * @return void
	 */
	public function renderCrawlers(): void {
		$this->guard();

		$data        = $this->baseData();
		$data['run'] = array( 'crawler' => CrawlerChecker::check( Settings::all() ) );

		include SEOMILA_DIR . 'admin/views/ai/crawlers.php';
	}

	/**
	 * Render the content analyzer page.
	 *
	 * @return void
	 */
	public function renderContent(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/content.php';
	}

	/**
	 * Render the answer optimization page.
	 *
	 * @return void
	 */
	public function renderAnswers(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/answers.php';
	}

	/**
	 * Render the entity analysis page.
	 *
	 * @return void
	 */
	public function renderEntities(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/entities.php';
	}

	/**
	 * Render the source and citation page.
	 *
	 * @return void
	 */
	public function renderSources(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/sources.php';
	}

	/**
	 * Render the schema validator page.
	 *
	 * @return void
	 */
	public function renderSchema(): void {
		$this->guard();

		$data = $this->buildData();

		include SEOMILA_DIR . 'admin/views/ai/schema.php';
	}

	/**
	 * Render the llms.txt page.
	 *
	 * @return void
	 */
	public function renderLlms(): void {
		$this->guard();

		$data = $this->baseData();

		$data['llms']  = array(
			'enabled' => (bool) AiSettings::get( 'llms_enabled', false ),
			'url'     => LlmsTxt::url(),
			'stored'  => LlmsTxt::stored(),
			'probe'   => Cache::get( 'llms_probe' ),
			'preview' => LlmsTxt::text( true ),
		);
		$data['pages'] = get_posts(
			array(
				'numberposts' => 50,
				'post_type'   => 'page',
				'post_status' => 'publish',
				'orderby'     => 'title',
				'order'       => 'ASC',
			)
		);

		include SEOMILA_DIR . 'admin/views/ai/llms.php';
	}

	/**
	 * Render the AI visibility page.
	 *
	 * @return void
	 */
	public function renderVisibility(): void {
		$this->guard();

		$data = $this->baseData();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Read-only list pagination; value is normalized and cast to a positive integer.
		$page = isset( $_GET['paged'] ) ? max( 1, \SeoMila\Core\Value::absint( wp_unslash( $_GET['paged'] ) ) ) : 1;
		$list = VisibilityStore::paginate( VisibilityStore::all(), $page );

		$data['visibility'] = $list;
		$data['platforms']  = VisibilityStore::platforms();
		$data['citations']  = VisibilityStore::citationStates();

		include SEOMILA_DIR . 'admin/views/ai/visibility.php';
	}

	/**
	 * Render the recommendations page.
	 *
	 * @return void
	 */
	public function renderRecommendations(): void {
		$this->guard();

		$data = $this->buildData();

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status filter.
		$filter = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : 'open';

		if ( ! in_array( $filter, array_merge( array( 'all' ), Recommendations::STATUSES ), true ) ) {
			$filter = 'open';
		}

		$recommendations         = \SeoMila\Core\Value::stringRows( $data['recommendations'] ?? array() );
		$data['recommendations'] = $recommendations;
		$data['filter']          = $filter;
		$data['counts']          = $this->counts( $recommendations );

		$filtered = array_values(
			array_filter(
				$recommendations,
				static function ( $recommendation ) use ( $filter ) {
					return 'all' === $filter || ( $recommendation['workflow'] ?? '' ) === $filter;
				}
			)
		);

		$data['groups'] = Recommendations::group( $filtered );

		include SEOMILA_DIR . 'admin/views/ai/recommendations.php';
	}

	/**
	 * Recompute the analysis and remember the timestamp.
	 *
	 * @return void
	 */
	public function recompute(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_recompute' );

		$run = Analysis::run( $this->document(), Settings::all(), CrawlerChecker::cached() );

		AiSettings::update(
			array(
				'analysis_post_id' => \SeoMila\Core\Value::int( is_array( $run['document'] ?? null ) ? ( $run['document']['id'] ?? 0 ) : 0 ),
				'last_analysis'    => time(),
			)
		);

		$this->redirect( self::MENU, 'recomputed' );
	}

	/**
	 * Run the crawler check now and clear its cache.
	 *
	 * @return void
	 */
	public function runCrawl(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_crawl_run' );

		Cache::delete( 'crawl' );
		CrawlerChecker::check( Settings::all(), null, true );

		$this->redirect( 'seomila-ai-crawlers', 'crawled' );
	}

	/**
	 * Store the document selected for content analysis.
	 *
	 * @return void
	 */
	public function selectPost(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_select_post' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized and cast to a positive integer.
		$post_id = isset( $_POST['analysis_post_id'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_POST['analysis_post_id'] ) ) : 0;
		$post    = $post_id > 0 ? get_post( $post_id ) : null;
		$types   = Sanitization::postTypeList( Settings::get( 'enabled_post_types', array() ) );

		$valid = $post instanceof \WP_Post
			&& 'publish' === $post->post_status
			&& in_array( $post->post_type, $types, true )
			&& Permissions::canEditPost( $post_id );

		if ( $valid ) {
			AiSettings::update( array( 'analysis_post_id' => $post_id ) );
		}

		$this->redirect( 'seomila-ai-content', $valid ? 'selected' : 'invalid' );
	}

	/**
	 * Probe the external links of the analysed document.
	 *
	 * @return void
	 */
	public function checkLinks(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_link_check' );

		$post = $this->document();

		if ( null === $post ) {
			$this->redirect( 'seomila-ai-sources', 'invalid' );
			return;
		}

		$document = Html::parse( (string) $post->post_content );
		$urls     = array();

		foreach ( $document['links'] as $link ) {
			if ( empty( $link['internal'] ) ) {
				$urls[] = (string) $link['url'];
			}
		}

		$result = SourceChecker::checkBrokenLinks( $urls, array( Probe::class, 'get' ), 5 );

		Cache::set( 'links_' . $post->ID, $result, DAY_IN_SECONDS );

		$this->redirect( 'seomila-ai-sources', 'links' );
	}

	/**
	 * Save the llms.txt settings.
	 *
	 * @return void
	 */
	public function saveLlms(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_llms_save' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized and cast to a boolean.
		$enabled = isset( $_POST['llms_enabled'] ) ? (bool) \SeoMila\Core\Value::absint( wp_unslash( $_POST['llms_enabled'] ) ) : false;
		$pages   = isset( $_POST['llms_pages'] ) && is_array( $_POST['llms_pages'] )
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request values are normalized and cast to positive integers.
			? array_map( array( \SeoMila\Core\Value::class, 'absint' ), wp_unslash( $_POST['llms_pages'] ) )
			: array();

		AiSettings::update(
			array(
				'llms_enabled' => $enabled,
				'llms_pages'   => $pages,
			)
		);

		flush_rewrite_rules( false );
		Cache::delete( 'llms_probe' );

		$this->redirect( 'seomila-ai-llms', 'saved' );
	}

	/**
	 * Regenerate and store the llms.txt file.
	 *
	 * @return void
	 */
	public function generateLlms(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_llms_generate' );

		LlmsTxt::store( LlmsTxt::generate() );
		Cache::delete( 'llms_probe' );

		$this->redirect( 'seomila-ai-llms', 'generated' );
	}

	/**
	 * Probe the llms.txt availability.
	 *
	 * @return void
	 */
	public function probeLlms(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_llms_probe' );

		LlmsTxt::probe( null, true );

		$this->redirect( 'seomila-ai-llms', 'probed' );
	}

	/**
	 * Add a visibility record.
	 *
	 * @return void
	 */
	public function addVisibility(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_visibility_add' );

		$input = array(
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'date'       => isset( $_POST['date'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_POST['date'] ) ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'platform'   => isset( $_POST['platform'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['platform'] ) ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'query'      => isset( $_POST['query'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_POST['query'] ) ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'url'        => isset( $_POST['url'] ) ? esc_url_raw( \SeoMila\Core\Value::string( wp_unslash( $_POST['url'] ) ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'source_url' => isset( $_POST['source_url'] ) ? esc_url_raw( \SeoMila\Core\Value::string( wp_unslash( $_POST['source_url'] ) ) ) : '',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'citation'   => isset( $_POST['citation'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['citation'] ) ) ) : 'unknown',
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
			'notes'      => isset( $_POST['notes'] ) ? sanitize_textarea_field( \SeoMila\Core\Value::string( wp_unslash( $_POST['notes'] ) ) ) : '',
		);

		$result = VisibilityStore::add( $input );

		$this->redirect( 'seomila-ai-visibility', $result['ok'] ? 'added' : 'invalid' );
	}

	/**
	 * Delete a visibility record.
	 *
	 * @return void
	 */
	public function deleteVisibility(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_visibility_delete' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized and cast to a positive integer.
		$id = isset( $_POST['record'] ) ? \SeoMila\Core\Value::absint( wp_unslash( $_POST['record'] ) ) : 0;

		$this->redirect( 'seomila-ai-visibility', $id > 0 && VisibilityStore::delete( $id ) ? 'deleted' : 'invalid' );
	}

	/**
	 * Update one recommendation status.
	 *
	 * @return void
	 */
	public function updateRecommendation(): void {
		$this->guard();

		check_admin_referer( 'seomila_ai_recommendation' );

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
		$id = isset( $_POST['recommendation'] ) ? sanitize_text_field( \SeoMila\Core\Value::string( wp_unslash( $_POST['recommendation'] ) ) ) : '';
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Request value is normalized before sanitization.
		$status = isset( $_POST['status'] ) ? sanitize_key( \SeoMila\Core\Value::string( wp_unslash( $_POST['status'] ) ) ) : '';

		$saved = Recommendations::setStatus( $id, $status );

		$this->redirect( self::RECOMMENDATIONS, $saved ? 'saved' : 'invalid' );
	}

	/**
	 * Deny access to users without the capability.
	 *
	 * @return void
	 */
	private function guard(): void {
		if ( ! Permissions::canManageSettings() ) {
			wp_die( esc_html__( 'You are not allowed to access this page.', 'seomila' ) );
		}
	}

	/**
	 * Redirect back to a module page with a notice code.
	 *
	 * @param string $page   Page slug.
	 * @param string $notice Notice code.
	 * @return void
	 */
	private function redirect( string $page, string $notice ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'page'              => $page,
					'seomila-ai-notice' => $notice,
				),
				admin_url( 'admin.php' )
			)
		);
		exit;
	}

	/**
	 * Document analysed by default: the stored selection when valid, otherwise
	 * the most recently modified published post of an enabled type.
	 *
	 * @return \WP_Post|null
	 */
	private function document(): ?\WP_Post {
		$settings = Settings::all();
		$selected = \SeoMila\Core\Value::int( AiSettings::get( 'analysis_post_id', 0 ) );
		$types    = Sanitization::postTypeList( $settings['enabled_post_types'] ?? array() );

		if ( $selected > 0 ) {
			$post = get_post( $selected );

			if ( $post instanceof \WP_Post && 'publish' === $post->post_status && in_array( $post->post_type, $types, true ) ) {
				return $post;
			}
		}

		return Analysis::representativePost( $settings );
	}

	/**
	 * Build the view data for the module pages.
	 *
	 * @return array<string, mixed>
	 */
	private function buildData(): array {
		$settings = Settings::all();
		$document = $this->document();
		$crawler  = CrawlerChecker::cached();
		$links    = null;

		if ( null !== $document ) {
			$cached_links = Cache::get( 'links_' . $document->ID );

			if ( is_array( $cached_links ) ) {
				$links = \SeoMila\Core\Value::map( $cached_links );
			}
		}

		$run         = $this->runAnalysis( $document, $settings, $crawler, $links );
		$results     = \SeoMila\Core\Value::stringMap( $run['results'] ?? array() );
		$scoring     = Scoring::evaluate( $results );
		$document_id = is_array( $run['document'] ?? null ) ? \SeoMila\Core\Value::int( $run['document']['id'] ?? 0 ) : 0;

		$recommendations = Recommendations::apply(
			Recommendations::build( $results, $document_id ),
			Recommendations::statuses()
		);

		return array_merge(
			$this->baseData(),
			array(
				'run'             => $run,
				'scoring'         => $scoring,
				'recommendations' => $recommendations,
				'last_run'        => \SeoMila\Core\Value::int( AiSettings::get( 'last_analysis', 0 ) ),
			)
		);
	}

	/**
	 * Run the local analysis, cached by document, settings and probe results.
	 *
	 * @param \WP_Post|null             $document Document being analysed.
	 * @param array<string, mixed>      $settings Plugin settings.
	 * @param array<string, mixed>|null $crawler  Cached crawler result.
	 * @param array<string, mixed>|null $links    Cached link check result.
	 * @return array<string, mixed>
	 */
	private function runAnalysis( ?\WP_Post $document, array $settings, ?array $crawler, ?array $links ): array {
		$payload = array(
			'version'  => SEOMILA_VERSION,
			'post'     => null !== $document ? (int) $document->ID : 0,
			'modified' => null !== $document ? (string) $document->post_modified_gmt . '|' . (string) $document->post_modified : '',
			'settings' => $settings,
			'crawler'  => $crawler,
			'links'    => $links,
			'last_run' => \SeoMila\Core\Value::int( AiSettings::get( 'last_analysis', 0 ) ),
		);
		$encoded = wp_json_encode( $payload );
		$key     = 'run_' . md5( false === $encoded ? 'no-payload' : $encoded );
		$cached  = Cache::get( $key );

		if ( is_array( $cached ) && isset( $cached['results'] ) && is_array( $cached['results'] ) ) {
			return \SeoMila\Core\Value::map( $cached );
		}

		$run = Analysis::run( $document, $settings, $crawler, $links );

		Cache::set( $key, $run, 15 * MINUTE_IN_SECONDS );

		return $run;
	}

	/**
	 * View data shared by every module screen that does not need the analysis.
	 *
	 * @return array<string, string>
	 */
	private function baseData(): array {
		return array(
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin notice code.
			'notice'       => isset( $_GET['seomila-ai-notice'] ) ? sanitize_key( wp_unslash( $_GET['seomila-ai-notice'] ) ) : '',
			'base_url'     => admin_url( 'admin.php?page=' . self::MENU ),
			'rec_url'      => admin_url( 'admin.php?page=' . self::RECOMMENDATIONS ),
			'analysis_url' => admin_url( 'admin-post.php' ),
		);
	}

	/**
	 * Count recommendations per workflow status.
	 *
	 * @param array<int, array<string, string>> $recommendations Recommendations.
	 * @return array<string, int>
	 */
	private function counts( array $recommendations ): array {
		$counts = array(
			'all'       => count( $recommendations ),
			'open'      => 0,
			'completed' => 0,
			'ignored'   => 0,
		);

		foreach ( $recommendations as $recommendation ) {
			$workflow = $recommendation['workflow'] ?? 'open';

			if ( isset( $counts[ $workflow ] ) ) {
				++$counts[ $workflow ];
			}
		}

		return $counts;
	}
}
