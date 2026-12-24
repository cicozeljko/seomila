<?php
/**
 * Add/edit redirect rule view.
 *
 * @package SeoMila
 *
 * @var array<string, mixed> $data View data prepared by RedirectsAdmin::formData().
 */

use SeoMila\Admin\Components;
use SeoMila\Redirects\Admin\RedirectsAdmin;
use SeoMila\Redirects\RuleValidator;

defined( 'ABSPATH' ) || exit;

$seomila_rule         = is_array( $data['rule'] ?? null ) ? $data['rule'] : array();
$seomila_errors       = is_array( $data['errors'] ?? null ) ? $data['errors'] : array();
$seomila_is_edit      = ! empty( $data['is_edit'] );
$seomila_links        = is_array( $data['links'] ?? null ) ? $data['links'] : array();
$seomila_id           = \SeoMila\Core\Value::int( ( $seomila_rule['id'] ?? 0 ) );
$seomila_status       = \SeoMila\Core\Value::int( ( $seomila_rule['status_code'] ?? 301 ) );
$seomila_type         = \SeoMila\Core\Value::string( ( $seomila_rule['match_type'] ?? 'exact' ) );
$seomila_query        = \SeoMila\Core\Value::string( ( $seomila_rule['query_mode'] ?? 'preserve' ) );
$seomila_query_match  = \SeoMila\Core\Value::string( ( $seomila_rule['query_match'] ?? 'any' ) );
$seomila_source_query = \SeoMila\Core\Value::string( ( $seomila_rule['source_query'] ?? '' ) );

if ( ! in_array( $seomila_status, RuleValidator::STATUS_CODES, true ) ) {
	$seomila_status = 301;
}

if ( ! in_array( $seomila_type, RuleValidator::MATCH_TYPES, true ) ) {
	$seomila_type = 'exact';
}

if ( ! in_array( $seomila_query, RuleValidator::QUERY_MODES, true ) ) {
	$seomila_query = 'preserve';
}

if ( ! in_array( $seomila_query_match, RuleValidator::QUERY_MATCH_MODES, true ) ) {
	$seomila_query_match = 'any';
}

$seomila_hide_target = RuleValidator::isNoTargetStatus( $seomila_status );
$seomila_hide_prefix = 'prefix' !== $seomila_type;
$seomila_is_regex    = 'regex' === $seomila_type;
$seomila_starts      = RuleValidator::scheduleForInput( \SeoMila\Core\Value::string( ( $seomila_rule['starts_at'] ?? '' ) ) );
$seomila_ends        = RuleValidator::scheduleForInput( \SeoMila\Core\Value::string( ( $seomila_rule['ends_at'] ?? '' ) ) );

$seomila_status_options = array(
	301 => __( '301 Moved Permanently (permanent, default)', 'seomila' ),
	308 => __( '308 Permanent Redirect (permanent, keeps request method)', 'seomila' ),
	302 => __( '302 Found (temporary)', 'seomila' ),
	307 => __( '307 Temporary Redirect (temporary, keeps request method)', 'seomila' ),
	410 => __( '410 Gone (no destination)', 'seomila' ),
	451 => __( '451 Unavailable For Legal Reasons (no destination)', 'seomila' ),
);

$seomila_redirect_page = array(
	'title'       => $seomila_is_edit ? __( 'Edit redirect rule', 'seomila' ) : __( 'Add redirect rule', 'seomila' ),
	'description' => __( 'Use an exact path for a single URL, a prefix to cover a folder, or a regular expression for advanced patterns. Use 301 for permanent moves, temporary codes for short-term changes, 410 when content is permanently removed without a replacement, and 451 when content is unavailable for legal reasons.', 'seomila' ),
	'active_tab'  => RedirectsAdmin::PAGE,
);

include SEOMILA_DIR . 'admin/views/redirects/partials/page-start.php';
?>

	<?php if ( array() !== $seomila_errors ) : ?>
		<div class="seomila-alert seomila-alert--error" role="alert">
			<span class="seomila-alert__icon"><?php echo Components::icon( 'warning', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?></span>
			<p class="seomila-alert__head"><?php echo esc_html__( 'Please fix the following errors:', 'seomila' ); ?></p>
			<ul>
				<?php foreach ( $seomila_errors as $seomila_error ) : ?>
					<li><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_error ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<section class="seomila-card">
		<h2><?php echo esc_html( $seomila_is_edit ? __( 'Rule details', 'seomila' ) : __( 'New redirect rule', 'seomila' ) ); ?></h2>
		<form method="post" action="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['form_post'] ?? '' ) ) ); ?>" class="seomila-form" data-seomila-redirect-form>
			<?php wp_nonce_field( 'seomila_redirect_save' ); ?>
			<input type="hidden" name="action" value="seomila_redirect_save" />
			<input type="hidden" name="id" value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_id ) ); ?>" />

			<div class="seomila-fields">
				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-source"><?php echo esc_html__( 'Source path', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input
							type="text"
							id="seomila-redirect-source"
							name="source_path"
							class="seomila-input seomila-redirect-field--wide"
							value="<?php echo esc_attr( \SeoMila\Core\Value::string( ( $seomila_rule['source_path'] ?? '' ) ) ); ?>"
							placeholder="/old-page/"
							required
							<?php if ( isset( $seomila_errors['source_path'] ) ) : ?>
								aria-invalid="true"
							<?php endif; ?>
						/>
						<p class="description" data-seomila-path-hint>
							<?php echo esc_html__( 'Site-relative path such as /old-page/. A full URL on this site is also accepted. Use an encoded path (%20 for spaces); query strings and fragments are not matched.', 'seomila' ); ?>
						</p>
						<p class="description" data-seomila-regex-hint<?php echo $seomila_is_regex ? '' : ' hidden'; ?>>
							<?php echo esc_html__( 'Regular expression without delimiters, matched against the normalized path with a leading slash and no trailing slash, for example /old-([0-9]+)/? or /category/(.*)/page/([0-9]+). The pattern is fully anchored and cannot contain #. Use $1-$9 in the destination to insert capture groups.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['source_path'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['source_path'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-match"><?php echo esc_html__( 'Match type', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<select id="seomila-redirect-match" name="match_type" class="seomila-select">
							<option value="exact"<?php selected( $seomila_type, 'exact' ); ?>><?php echo esc_html__( 'Exact path', 'seomila' ); ?></option>
							<option value="prefix"<?php selected( $seomila_type, 'prefix' ); ?>><?php echo esc_html__( 'Prefix (folder and everything below it)', 'seomila' ); ?></option>
							<option value="regex"<?php selected( $seomila_type, 'regex' ); ?>><?php echo esc_html__( 'Regular expression (advanced)', 'seomila' ); ?></option>
						</select>
						<p class="description">
							<?php echo esc_html__( 'Exact matches one path. Prefix matches the path itself and every path below it on a segment boundary, so /old does not match /older. Regex rules run only when no exact rule and no longer prefix rule matches.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['match_type'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['match_type'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-status"><?php echo esc_html__( 'HTTP status', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<select id="seomila-redirect-status" name="status_code" class="seomila-select">
							<?php foreach ( $seomila_status_options as $seomila_code => $seomila_label ) : ?>
								<option value="<?php echo esc_attr( \SeoMila\Core\Value::string( $seomila_code ) ); ?>"<?php selected( $seomila_status, $seomila_code ); ?>><?php echo esc_html( $seomila_label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description">
							<?php echo esc_html__( 'Use 301 or 308 for permanent moves. Use 302 or 307 only while the change is temporary so search engines keep the original URL. 410 tells search engines and visitors that the content is gone and has no replacement. 451 is used when a page is unavailable for legal reasons.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['status_code'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['status_code'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row" data-seomila-target-fields<?php echo $seomila_hide_target ? ' hidden' : ''; ?>>
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-target"><?php echo esc_html__( 'Destination', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input
							type="text"
							id="seomila-redirect-target"
							name="target_url"
							class="seomila-input seomila-redirect-field--wide"
							value="<?php echo esc_attr( \SeoMila\Core\Value::string( ( $seomila_rule['target_url'] ?? '' ) ) ); ?>"
							placeholder="/new-page/"
							<?php if ( isset( $seomila_errors['target_url'] ) ) : ?>
								aria-invalid="true"
							<?php endif; ?>
						/>
						<label class="seomila-check-row" for="seomila-redirect-external">
							<input type="checkbox" class="seomila-check" id="seomila-redirect-external" name="is_external" value="1"<?php checked( ! empty( $seomila_rule['is_external'] ) ); ?> />
							<span>
								<strong><?php echo esc_html__( 'External destination (another domain)', 'seomila' ); ?></strong>
								<small><?php echo esc_html__( 'Required for a different host. Confirm that you control the destination. Query strings are not forwarded to external destinations by default.', 'seomila' ); ?></small>
							</span>
						</label>
						<p class="description">
							<?php echo esc_html__( 'Use a site-relative path such as /new-page/ or a full http(s) URL. For a same-site URL, the domain is removed and the path is stored. If the destination already has query parameters, they take precedence over incoming ones. Regex rules can use $1-$9 in the destination path or query.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['target_url'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['target_url'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row" data-seomila-prefix-fields<?php echo $seomila_hide_prefix ? ' hidden' : ''; ?>>
					<div class="seomila-field-row__label">
						<span class="seomila-field__label"><?php echo esc_html__( 'Prefix options', 'seomila' ); ?></span>
					</div>
					<div class="seomila-field-row__control">
						<?php
						$seomila_append_toggle = Components::toggle(
							'seomila-redirect-append',
							'append_path',
							! empty( $seomila_rule['append_path'] ),
							__( 'Carry over the remaining path', 'seomila' )
						);
						echo $seomila_append_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
						?>
						<p class="description">
							<?php echo esc_html__( 'Example: with source /old-blog/, destination /blog/ and this option on, /old-blog/vest/ redirects to /blog/vest/. Leave it off to send every matching path to the same destination.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['append_path'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['append_path'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-query"><?php echo esc_html__( 'Query string', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<select id="seomila-redirect-query" name="query_mode" class="seomila-select">
							<option value="preserve"<?php selected( $seomila_query, 'preserve' ); ?>><?php echo esc_html__( 'Preserve incoming query string', 'seomila' ); ?></option>
							<option value="ignore"<?php selected( $seomila_query, 'ignore' ); ?>><?php echo esc_html__( 'Ignore incoming query string', 'seomila' ); ?></option>
						</select>
						<p class="description">
							<?php echo esc_html__( 'Preserving keeps UTM and other analytics parameters on local redirects. Target query parameters override incoming parameters with the same name. Use Ignore for external destinations unless you explicitly need to forward parameters.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['query_mode'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['query_mode'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-query-match"><?php echo esc_html__( 'Query string matching', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<select id="seomila-redirect-query-match" name="query_match" class="seomila-select">
							<option value="any"<?php selected( $seomila_query_match, 'any' ); ?>><?php echo esc_html__( 'Any query string (default)', 'seomila' ); ?></option>
							<option value="exact"<?php selected( $seomila_query_match, 'exact' ); ?>><?php echo esc_html__( 'Exact query string match', 'seomila' ); ?></option>
							<option value="contains"<?php selected( $seomila_query_match, 'contains' ); ?>><?php echo esc_html__( 'Contains all condition parameters', 'seomila' ); ?></option>
						</select>
						<p class="description">
							<?php echo esc_html__( 'By default the query string is ignored when matching and only the path decides. Exact requires the incoming query string to match the condition with no extra parameters. Contains requires every condition parameter to be present with the same value, and allows extra parameters. Query matching is evaluated after the path match and before outgoing query handling.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['query_match'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['query_match'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row" data-seomila-query-condition-row<?php echo 'any' === $seomila_query_match ? ' hidden' : ''; ?>>
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-source-query"><?php echo esc_html__( 'Query string condition', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input
							type="text"
							id="seomila-redirect-source-query"
							name="source_query"
							class="seomila-input seomila-redirect-field--wide"
							value="<?php echo esc_attr( $seomila_source_query ); ?>"
							placeholder="utm_source=newsletter&amp;ref=spring"
							<?php echo 'any' === $seomila_query_match ? 'disabled' : ''; ?>
							<?php if ( isset( $seomila_errors['source_query'] ) ) : ?>
								aria-invalid="true"
							<?php endif; ?>
						/>
						<p class="description">
							<?php echo esc_html__( 'Query parameters without the leading ?. Parameter order does not matter; the condition is stored in a canonical order. Example: utm_source=newsletter&ref=spring. For exact, the request must contain exactly these parameters; for contains, extra request parameters are allowed.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['source_query'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['source_query'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<span class="seomila-field__label"><?php echo esc_html__( 'Schedule (optional)', 'seomila' ); ?></span>
					</div>
					<div class="seomila-field-row__control">
						<div class="seomila-redirect-schedule">
							<p>
								<label for="seomila-redirect-starts"><?php echo esc_html__( 'Start date and time', 'seomila' ); ?></label>
								<input type="datetime-local" id="seomila-redirect-starts" name="starts_at" class="seomila-input" value="<?php echo esc_attr( $seomila_starts ); ?>" />
							</p>
							<p>
								<label for="seomila-redirect-ends"><?php echo esc_html__( 'End date and time', 'seomila' ); ?></label>
								<input type="datetime-local" id="seomila-redirect-ends" name="ends_at" class="seomila-input" value="<?php echo esc_attr( $seomila_ends ); ?>" />
							</p>
						</div>
						<p class="description">
							<?php echo esc_html__( 'Leave both fields empty to keep the rule active whenever it is enabled. Times use the site timezone. Before the start time the rule is scheduled; after the end time it is expired and inactive on the frontend. Inactive rules are never applied.', 'seomila' ); ?>
						</p>
						<?php if ( isset( $seomila_errors['starts_at'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['starts_at'] ) ); ?></p>
						<?php endif; ?>
						<?php if ( isset( $seomila_errors['ends_at'] ) ) : ?>
							<p class="seomila-field-error"><?php echo esc_html( \SeoMila\Core\Value::string( $seomila_errors['ends_at'] ) ); ?></p>
						<?php endif; ?>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<span class="seomila-field__label"><?php echo esc_html__( 'Status', 'seomila' ); ?></span>
					</div>
					<div class="seomila-field-row__control">
						<?php
						$seomila_active_toggle = Components::toggle(
							'seomila-redirect-active',
							'is_active',
							! empty( $seomila_rule['is_active'] ),
							__( 'Rule active', 'seomila' )
						);
						echo $seomila_active_toggle; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped component markup.
						?>
						<p class="description">
							<?php echo esc_html__( 'Inactive rules stay in the list but are not applied on the frontend.', 'seomila' ); ?>
						</p>
					</div>
				</div>

				<div class="seomila-field-row">
					<div class="seomila-field-row__label">
						<label for="seomila-redirect-note"><?php echo esc_html__( 'Note', 'seomila' ); ?></label>
					</div>
					<div class="seomila-field-row__control">
						<input
							type="text"
							id="seomila-redirect-note"
							name="note"
							class="seomila-input"
							maxlength="255"
							value="<?php echo esc_attr( \SeoMila\Core\Value::string( ( $seomila_rule['note'] ?? '' ) ) ); ?>"
							placeholder="<?php echo esc_attr__( 'Optional internal note', 'seomila' ); ?>"
						/>
						<p class="description"><?php echo esc_html__( 'Internal note for colleagues. Not shown on the frontend.', 'seomila' ); ?></p>
					</div>
				</div>
			</div>

			<div class="seomila-redirect-form-actions">
				<button type="submit" class="seomila-btn seomila-btn--primary">
					<?php echo Components::icon( 'check', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup. ?>
					<span><?php echo esc_html__( 'Save rule', 'seomila' ); ?></span>
				</button>
				<a class="seomila-btn seomila-btn--ghost" href="<?php echo esc_url( \SeoMila\Core\Value::string( ( $seomila_links['list'] ?? '' ) ) ); ?>">
					<?php echo esc_html__( 'Cancel', 'seomila' ); ?>
				</a>
			</div>
		</form>
	</section>

<?php include SEOMILA_DIR . 'admin/views/redirects/partials/page-end.php'; ?>
