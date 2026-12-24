<?php
/**
 * Shared start markup for AI Search screens.
 *
 * @package SeoMila
 *
 * @var array{title?: string, description?: string, active_tab?: string} $seomila_ai_page
 */

defined( 'ABSPATH' ) || exit;

$seomila_ai_page   = isset( $seomila_ai_page ) && is_array( $seomila_ai_page ) ? $seomila_ai_page : array();
$seomila_ai_title  = isset( $seomila_ai_page['title'] ) ? (string) $seomila_ai_page['title'] : __( 'AI Search', 'seomila' );
$seomila_ai_desc   = isset( $seomila_ai_page['description'] ) ? (string) $seomila_ai_page['description'] : '';
$seomila_ai_active = isset( $seomila_ai_page['active_tab'] ) ? (string) $seomila_ai_page['active_tab'] : 'seomila-ai';

$seomila_app_header = array(
	'title'       => $seomila_ai_title,
	'description' => $seomila_ai_desc,
);
?>
<div class="seomila-app seomila-ai">
	<?php include SEOMILA_DIR . 'admin/views/partials/app-header.php'; ?>
	<div class="seomila-layout">
		<main class="seomila-main">
			<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>
			<?php
			$seomila_admin_tabs   = \SeoMila\AiSearch\Admin\AiAdmin::tabs();
			$seomila_admin_active = $seomila_ai_active;
			include SEOMILA_DIR . 'admin/views/partials/admin-tabs.php';
			?>
