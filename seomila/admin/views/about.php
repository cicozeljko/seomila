<?php
/**
 * About view.
 *
 * @package SeoMila
 */

defined( 'ABSPATH' ) || exit;

$seomila_settings_header = array(
	'title'       => __( 'About SeoMila', 'seomila' ),
	'description' => __( 'An independent, lightweight SEO plugin for WordPress.', 'seomila' ),
	'badges'      => array(
		array(
			'label' => 'v' . SEOMILA_VERSION,
			'state' => 'info',
		),
		array(
			'label' => __( 'GPL-2.0-or-later', 'seomila' ),
			'state' => 'off',
		),
	),
);

include SEOMILA_DIR . 'admin/views/partials/settings-header.php';
?>
<div class="seomila-layout">
	<main class="seomila-main">
		<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>
<section class="seomila-card seomila-card--wide">
	<h2><?php echo esc_html__( 'What SeoMila does', 'seomila' ); ?></h2>

	<p>
		<?php echo esc_html__( 'SeoMila adds the essential SEO tools to a WordPress site: SEO title and meta description fields, canonical and robots controls for every supported post type, Open Graph and Twitter Card tags with an image fallback, one validated JSON-LD graph, integration with the native WordPress sitemap and a local content analysis inside the editor.', 'seomila' ); ?>
	</p>

	<p>
		<?php echo esc_html__( 'The AI Search Optimization module extends this with deterministic, local checks for AI search and answer engines: crawler access for eight agents, content structure and quality signals, answer and entity analysis, source transparency, a schema validator, an optional virtual llms.txt and manual AI citation tracking. Its score is an internal diagnostic, not a ranking or citation promise.', 'seomila' ); ?>
	</p>

	<h3><?php echo esc_html__( 'How it works', 'seomila' ); ?></h3>

	<ul class="seomila-list">
		<li><?php echo esc_html__( 'Everything runs locally: no accounts, no external services, no tracking, no AI APIs and no scraping.', 'seomila' ); ?></li>
		<li><?php echo esc_html__( 'Metadata is stored with WordPress APIs: one settings option, the AI module options and _seomila_ post meta. No custom tables are created.', 'seomila' ); ?></li>
		<li><?php echo esc_html__( 'Frontend output is controlled by one mode: Active, Compatibility or Disabled. Compatibility keeps another theme or plugin in charge without duplicate tags.', 'seomila' ); ?></li>
		<li><?php echo esc_html__( 'Deactivation and uninstall keep data by default; when “Keep settings and metadata when SeoMila is deactivated or uninstalled” is off, either action removes SeoMila data. robots.txt and content are never modified automatically.', 'seomila' ); ?></li>
		<li><?php echo esc_html__( 'The administration is translation-ready and ships twelve bundled translations: Serbian (Cyrillic), Croatian, Bosnian, Bulgarian, Slovenian, German, Spanish, French, Russian, Swedish, Norwegian Bokmål and Welsh.', 'seomila' ); ?></li>
	</ul>

	<p class="seomila-muted">
		<?php echo esc_html__( 'Documentation is provided in readme.txt. The plugin is licensed under GPL-2.0-or-later.', 'seomila' ); ?>
	</p>
	<p class="seomila-muted">
		Author: <a href="https://artcentar.org/" target="_blank" rel="noopener noreferrer">Cico Željko</a> 
	</p>
</section>
	</main>
	<aside class="seomila-sidebar">
		<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
	</aside>
</div>
