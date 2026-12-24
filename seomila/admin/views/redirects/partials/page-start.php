<?php
/**
 * Shared start markup for redirect module screens.
 *
 * @package SeoMila
 *
 * @var array{title?: string, description?: string, active_tab?: string, badges?: array<int, array{label: string, state: string}>} $seomila_redirect_page
 */

defined( 'ABSPATH' ) || exit;

$seomila_redirect_page   = isset( $seomila_redirect_page ) && is_array( $seomila_redirect_page ) ? $seomila_redirect_page : array();
$seomila_redirect_title  = isset( $seomila_redirect_page['title'] ) ? \SeoMila\Core\Value::string( $seomila_redirect_page['title'] ) : __( 'Redirects', 'seomila' );
$seomila_redirect_desc   = isset( $seomila_redirect_page['description'] ) ? \SeoMila\Core\Value::string( $seomila_redirect_page['description'] ) : '';
$seomila_redirect_active = isset( $seomila_redirect_page['active_tab'] ) ? \SeoMila\Core\Value::string( $seomila_redirect_page['active_tab'] ) : 'seomila-redirects';
$seomila_redirect_badges = isset( $seomila_redirect_page['badges'] ) && is_array( $seomila_redirect_page['badges'] ) ? $seomila_redirect_page['badges'] : array();

$seomila_app_header = array(
	'title'       => $seomila_redirect_title,
	'description' => $seomila_redirect_desc,
	'badges'      => $seomila_redirect_badges,
);
?>
<div class="seomila-app seomila-redirects">
	<?php include SEOMILA_DIR . 'admin/views/partials/app-header.php'; ?>
	<div class="seomila-layout">
		<main class="seomila-main">
			<?php include SEOMILA_DIR . 'admin/views/partials/primary-nav.php'; ?>
			<?php
			$seomila_admin_tabs   = \SeoMila\Redirects\Admin\RedirectsAdmin::tabs();
			$seomila_admin_active = $seomila_redirect_active;
			include SEOMILA_DIR . 'admin/views/partials/admin-tabs.php';
			?>
