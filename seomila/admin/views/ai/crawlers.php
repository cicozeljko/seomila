<?php
/**
 * Crawler checker view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data Prepared by AiAdmin::renderCrawlers().
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_run     = is_array( $data['run'] ?? null ) ? $data['run'] : array();
$seomila_ai_crawler = is_array( $seomila_ai_run['crawler'] ?? null ) ? \SeoMila\Core\Value::map( $seomila_ai_run['crawler'] ) : null;
$seomila_ai_details = is_array( $seomila_ai_crawler ) && is_array( $seomila_ai_crawler['details'] ?? null )
	? \SeoMila\Core\Value::stringMap( $seomila_ai_crawler['details'] )
	: array();
$seomila_ai_agents  = is_array( $seomila_ai_crawler ) && is_array( $seomila_ai_crawler['details'] ?? null )
	? \SeoMila\Core\Value::rows( $seomila_ai_crawler['details']['agents'] ?? array() )
	: array();

$seomila_ai_notices = array(
	'crawled' => __( 'Crawler check completed.', 'seomila' ),
);

$seomila_ai_notice       = \SeoMila\Core\Value::string( $data['notice'] ?? '' );
$seomila_ai_analysis_url = \SeoMila\Core\Value::string( $data['analysis_url'] ?? '' );
$seomila_ai_robots_url   = $seomila_ai_details['robots_url'] ?? '';
$seomila_ai_robots_error = $seomila_ai_details['robots_error'] ?? '';
$seomila_ai_sitemap_url  = $seomila_ai_details['sitemap_url'] ?? '';
$seomila_ai_canonical    = $seomila_ai_details['canonical'] ?? '';
$seomila_ai_meta_robots  = $seomila_ai_details['meta_robots'] ?? '';
$seomila_ai_x_robots     = $seomila_ai_details['x_robots'] ?? '';
$seomila_ai_robots_code  = \SeoMila\Core\Value::int( $seomila_ai_details['robots_status'] ?? 0 );
$seomila_ai_sitemap_code = \SeoMila\Core\Value::int( $seomila_ai_details['sitemap_status'] ?? 0 );

$seomila_ai_page = array(
	'title'       => __( 'AI Crawler Checker', 'seomila' ),
	'description' => __( 'Read-only check of robots.txt rules, the sitemap, the HTTP response and the robots signals that AI crawlers receive. SeoMila never modifies robots.txt. Access does not guarantee indexing or citation.', 'seomila' ),
	'active_tab'  => 'seomila-ai-crawlers',
);
include SEOMILA_DIR . 'admin/views/partials/ai-page-start.php';
?>

	<?php if ( isset( $seomila_ai_notices[ $seomila_ai_notice ] ) ) : ?>
		<?php echo \SeoMila\Admin\Components::notice( $seomila_ai_notices[ $seomila_ai_notice ], 'success' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup. ?>
	<?php endif; ?>

	<form action="<?php echo esc_url( $seomila_ai_analysis_url ); ?>" method="post" class="seomila-ai-actions">
		<?php wp_nonce_field( 'seomila_ai_crawl_run' ); ?>
		<input type="hidden" name="action" value="seomila_ai_crawl_run" />
		<button type="submit" class="button button-primary">
			<?php echo esc_html__( 'Run crawler check', 'seomila' ); ?>
		</button>
	</form>

	<?php if ( null === $seomila_ai_crawler ) : ?>
		<div class="seomila-card">
			<p><?php echo esc_html__( 'The crawler check has not run yet. It fetches robots.txt, the homepage and the sitemap once, then caches the result for one hour.', 'seomila' ); ?></p>
		</div>
	<?php else : ?>
		<p class="seomila-muted">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: date and time. */
					__( 'Last check: %s', 'seomila' ),
					wp_date( 'Y-m-d H:i', \SeoMila\Core\Value::int( $seomila_ai_crawler['timestamp'] ?? 0 ) )
				)
			);
			?>
		</p>

		<div class="seomila-ai-columns">
			<section class="seomila-card">
				<h2><?php echo esc_html__( 'robots.txt', 'seomila' ); ?></h2>
				<p><code><?php echo esc_html( $seomila_ai_robots_url ); ?></code></p>
				<p>
					<strong><?php echo esc_html__( 'Status', 'seomila' ); ?>:</strong>
					<?php echo esc_html( (string) $seomila_ai_robots_code ); ?>
				</p>
				<?php if ( '' !== $seomila_ai_robots_error ) : ?>
					<p class="seomila-muted"><?php echo esc_html( $seomila_ai_robots_error ); ?></p>
				<?php endif; ?>
				<p class="seomila-muted">
					<?php echo esc_html__( 'Rules are evaluated locally for each crawler; the site is not crawled eight times.', 'seomila' ); ?>
				</p>
			</section>

			<section class="seomila-card">
				<h2><?php echo esc_html__( 'Sitemap', 'seomila' ); ?></h2>
				<p><code><?php echo esc_html( $seomila_ai_sitemap_url ); ?></code></p>
				<p>
					<strong><?php echo esc_html__( 'Status', 'seomila' ); ?>:</strong>
					<?php echo esc_html( (string) $seomila_ai_sitemap_code ); ?>
				</p>
			</section>

			<section class="seomila-card">
				<h2><?php echo esc_html__( 'Response signals', 'seomila' ); ?></h2>
				<ul class="seomila-list">
					<li>
						<strong><?php echo esc_html__( 'Canonical', 'seomila' ); ?>:</strong>
						<?php echo '' === $seomila_ai_canonical ? esc_html__( 'not found', 'seomila' ) : esc_html( $seomila_ai_canonical ); ?>
					</li>
					<li>
						<strong><?php echo esc_html__( 'Meta robots', 'seomila' ); ?>:</strong>
						<?php echo '' === $seomila_ai_meta_robots ? esc_html__( 'not found', 'seomila' ) : esc_html( $seomila_ai_meta_robots ); ?>
					</li>
					<li>
						<strong><?php echo esc_html__( 'X-Robots-Tag', 'seomila' ); ?>:</strong>
						<?php echo '' === $seomila_ai_x_robots ? esc_html__( 'not sent', 'seomila' ) : esc_html( $seomila_ai_x_robots ); ?>
					</li>
				</ul>
			</section>
		</div>

		<section class="seomila-card">
			<h2><?php echo esc_html__( 'Crawler rules', 'seomila' ); ?></h2>
			<div class="seomila-table-wrap responsive">
<table class="seomila-ai-table widefat striped">
				<caption class="screen-reader-text"><?php echo esc_html__( 'Robots.txt decision per crawler', 'seomila' ); ?></caption>
				<thead>
					<tr>
						<th scope="col"><?php echo esc_html__( 'Crawler', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Decision', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Matching rule', 'seomila' ); ?></th>
						<th scope="col"><?php echo esc_html__( 'Meaning', 'seomila' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( SeoMila\AiSearch\Checks::crawlers() as $seomila_ai_id => $seomila_ai_agent ) : ?>
						<?php $seomila_ai_row = $seomila_ai_agents[ $seomila_ai_id ] ?? null; ?>
						<tr>
							<th scope="row"><?php echo esc_html( $seomila_ai_agent['label'] ); ?></th>
							<td data-label="<?php echo esc_attr__( 'Decision', 'seomila' ); ?>">
								<?php if ( ! is_array( $seomila_ai_row ) ) : ?>
									<span class="seomila-pill seomila-pill--off"><?php echo esc_html__( 'Not checked', 'seomila' ); ?></span>
								<?php elseif ( ! empty( $seomila_ai_row['allowed'] ) ) : ?>
									<span class="seomila-pill seomila-pill--good"><?php echo esc_html__( 'Allowed', 'seomila' ); ?></span>
								<?php else : ?>
									<span class="seomila-pill seomila-pill--critical"><?php echo esc_html__( 'Blocked', 'seomila' ); ?></span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Matching rule', 'seomila' ); ?>">
								<?php if ( is_array( $seomila_ai_row ) && ! empty( $seomila_ai_row['matched'] ) ) : ?>
									<code><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_ai_row['type'] ?? '' ) . ' ' . \SeoMila\Core\Value::string( $seomila_ai_row['rule'] ?? '' ) ); ?></code>
								<?php else : ?>
									<span class="seomila-muted">-</span>
								<?php endif; ?>
							</td>
							<td data-label="<?php echo esc_attr__( 'Meaning', 'seomila' ); ?>" class="seomila-muted"><?php echo esc_html( $seomila_ai_agent['note'] ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
</div>
			<p class="description">
				<?php echo esc_html__( 'The OpenAI agents are not interchangeable: OAI-SearchBot is about search discovery, GPTBot is a model-training control, and ChatGPT-User is a user-initiated fetch.', 'seomila' ); ?>
			</p>
		</section>
	<?php endif; ?>
<?php include SEOMILA_DIR . 'admin/views/partials/ai-page-end.php'; ?>
