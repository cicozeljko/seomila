<?php
/**
 * Beginner help view.
 *
 * @package SeoMila
 */

defined( 'ABSPATH' ) || exit;

$seomila_settings_header = array(
	'title'       => __( 'Help', 'seomila' ),
	'description' => __( 'A practical guide for beginners: set up SeoMila, edit SEO fields and import an SEO JSON file.', 'seomila' ),
	'badges'      => array(
		array(
			'label' => __( 'Beginner guide', 'seomila' ),
			'state' => 'info',
		),
		array(
			'label' => __( 'SEO JSON import', 'seomila' ),
			'state' => 'info',
		),
	),
);

include SEOMILA_DIR . 'admin/views/partials/settings-header.php';
?>
<div class="seomila-layout">
	<main class="seomila-main">
		<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>
		<div class="seomila-help">
	<section class="seomila-card seomila-card--wide">
		<h2><?php echo esc_html__( '1. Quick start', 'seomila' ); ?></h2>
		<ol class="seomila-help__steps">
			<li><?php echo esc_html__( 'Open SeoMila → Settings and choose the meta output mode under Compatibility. Compatibility is the safe default: SeoMila stores the fields but prints nothing, so your theme or another SEO plugin keeps printing the tags. Switch to Active only when no other source prints SEO tags on your site.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Open Content SEO and select the post types that should have SEO fields in the editor, for example Posts and Pages. Public taxonomies attached to those post types receive term SEO fields automatically.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Open Social & Schema and set the site identity: choose Organization or Person and fill in the name. Add a logo or URL if you have one. Leave a field empty if the data does not exist; empty values are omitted, never invented.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Open Social & Schema and choose a default social image under Social sharing. It is used when a post has no custom social image, no featured image and a term has no term image.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Open Content SEO and select which post types appear in the native WordPress sitemap. Keep “Exclude noindex content” enabled if you do not want noindex posts or terms in the sitemap.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Click “Save changes” on each settings page. The Overview then shows the configuration status and any warning that needs attention.', 'seomila' ); ?></li>
		</ol>
	</section>

	<section class="seomila-card seomila-card--wide">
		<h2><?php echo esc_html__( '2. Edit SEO fields on a post, page or term', 'seomila' ); ?></h2>
		<p><?php echo esc_html__( 'When you edit a post or page of an enabled post type, a “SeoMila SEO” box appears in the editor. Fill in only what you need; every field is optional and has a sensible fallback.', 'seomila' ); ?></p>
		<p><?php echo esc_html__( 'Categories, tags, product categories and product tags have their own SeoMila fields on the term edit screen: SEO title, meta description, canonical URL, robots directives and social image. These fields control the term archive page and are excluded from the sitemap when “noindex” is selected.', 'seomila' ); ?></p>
		<ul class="seomila-list">
			<li><strong><?php echo esc_html__( 'SEO title', 'seomila' ); ?></strong> - <?php echo esc_html__( 'the title shown in the search result preview. Leave it empty to use the title template from the settings.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Meta description', 'seomila' ); ?></strong> - <?php echo esc_html__( 'a short summary for search results. Leave it empty to use the excerpt or an automatic content summary.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Focus keyword', 'seomila' ); ?></strong> - <?php echo esc_html__( 'used only for the local content analysis; it is not a ranking factor.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Canonical URL', 'seomila' ); ?></strong> - <?php echo esc_html__( 'advanced: set it only when this page should point search engines to a different address. Leave it empty to use the post permalink.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Robots: index / follow', 'seomila' ); ?></strong> - <?php echo esc_html__( 'leave on “Default (inherit)” for normal pages. Choose “noindex” to keep a page out of search results; it is also excluded from the sitemap when that option is enabled.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Social image', 'seomila' ); ?></strong> - <?php echo esc_html__( 'the image used when the page is shared. Without it, SeoMila uses the featured or term image, then the default social image from the settings.', 'seomila' ); ?></li>
		</ul>
		<p><?php echo esc_html__( 'The preview and character counters help you write a clear title and description, and the content analysis runs locally while you edit. Save the post to apply the changes.', 'seomila' ); ?></p>
	</section>

	<section class="seomila-card seomila-card--wide">
		<h2><?php echo esc_html__( '3. Import an SEO JSON file', 'seomila' ); ?></h2>
		<p><?php echo esc_html__( 'In the “SeoMila SEO” box, click “Import SEO JSON”, choose a .json file up to 512 KB, then click “Apply to fields”. The file is read in your browser and nothing is uploaded. Review the filled fields and save the post.', 'seomila' ); ?></p>
		<p><?php echo esc_html__( 'The recommended structure uses three main keys: title, description and primary_keyword. You can also include the optional keys canonical and robots_index (default, index, noindex) and robots_follow (default, follow, nofollow). The values may be placed directly at the top level or inside a nested “seo” object.', 'seomila' ); ?></p>
		<p><?php echo esc_html__( 'The file can also contain related_keywords, as in the example below. SeoMila accepts the structure, but the plugin has no related-keyword field, so related_keywords is not imported.', 'seomila' ); ?></p>
		<pre class="seomila-help__code"><code>{
	"title": "Agave in a Pot: Light, Watering, and Repotting",
	"description": "A practical guide to growing agave in a pot: varieties, bright light, sun acclimatization, infrequent watering, mineral substrate, repotting, and offsets.",
	"primary_keyword": "agave care",
	"related_keywords": [
		"agave in a pot",
		"watering agave",
		"repotting agave",
		"agave as a houseplant"
	]
}</code></pre>
		<p><?php echo esc_html__( 'Supported key aliases: title / seo_title / meta_title, description / meta_description, primary_keyword / focus_keyword / keyword, canonical / canonical_url. Only http and https canonical URLs are accepted.', 'seomila' ); ?></p>
	</section>

	<section class="seomila-card seomila-card--wide">
		<h2><?php echo esc_html__( '4. AI Search (optional)', 'seomila' ); ?></h2>
		<ul class="seomila-list">
			<li><?php echo esc_html__( 'The AI Search screens are extra diagnostics: crawler access, content structure, answers, entities, sources, a schema validator, an optional virtual llms.txt and manual AI citation tracking. No AI API is called and nothing is generated automatically.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'Choose the document analysed with “Document analysed”, then run the checks you need. The crawler check and the broken-link check contact the network only when you click their buttons; broken-link results are cached for one day.', 'seomila' ); ?></li>
			<li><?php echo esc_html__( 'If you want /llms.txt, open AI Search → llms.txt, enable “Serve /llms.txt” and save; the page lists only public content. The score on the dashboard is an internal diagnostic, not a ranking or citation promise.', 'seomila' ); ?></li>
		</ul>
	</section>

	<section class="seomila-card seomila-card--wide">
		<h2><?php echo esc_html__( '5. Troubleshooting', 'seomila' ); ?></h2>
		<ul class="seomila-list">
			<li><strong><?php echo esc_html__( 'No SeoMila box in the editor?', 'seomila' ); ?></strong> <?php echo esc_html__( 'Open Content SEO and enable the post type. Only users who can edit the post can see and save the fields.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'Tags appear twice on the page?', 'seomila' ); ?></strong> <?php echo esc_html__( 'Another SEO plugin or your theme is printing tags too. Use Compatibility mode in Settings or turn off the other source. The Overview warns you when it detects another output source.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'The JSON import says no supported fields were found?', 'seomila' ); ?></strong> <?php echo esc_html__( 'Check that the file is valid JSON, not larger than 512 KB, and contains at least one of the supported keys listed above.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( '/llms.txt returns 404?', 'seomila' ); ?></strong> <?php echo esc_html__( 'Enable it on the llms.txt screen and save, and make sure search engines are allowed to index the site in WordPress Settings → Reading.', 'seomila' ); ?></li>
			<li><strong><?php echo esc_html__( 'What happens to my data?', 'seomila' ); ?></strong> <?php echo esc_html__( 'Settings, post metadata and term metadata are kept when SeoMila is deactivated or uninstalled by default. Only if “Keep settings and metadata when SeoMila is deactivated or uninstalled” is turned off does deactivation or uninstall remove SeoMila data.', 'seomila' ); ?></li>
		</ul>
	</section>
		</div>
	</main>
	<aside class="seomila-sidebar">
		<?php include SEOMILA_DIR . 'admin/views/partials/sidebar.php'; ?>
	</aside>
</div>
