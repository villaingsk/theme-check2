<?php
/**
 * Admin page renderer.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Admin;

use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;
use Theme_Check2\Checker\Report\Json_Exporter;
use Theme_Check2\Checker\Runner;

class Page {
	/**
	 * Check runner.
	 *
	 * @var Runner
	 */
	private $runner;

	/**
	 * Constructor.
	 *
	 * @param Runner $runner Check runner.
	 */
	public function __construct( Runner $runner ) {
		$this->runner = $runner;
	}

	/**
	 * Registers the admin page.
	 *
	 * @return void
	 */
	public function register(): void {
		add_management_page(
			__( 'Theme Check2', 'theme-check2' ),
			__( 'Theme Check2', 'theme-check2' ),
			'manage_options',
			'theme-check2',
			array( $this, 'render' )
		);
	}

	/**
	 * Streams JSON export when requested.
	 *
	 * @return void
	 */
	public function maybe_export_json(): void {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( ! isset( $_GET['page'], $_GET['theme_check2_export'] ) || 'theme-check2' !== $_GET['page'] ) {
			return;
		}

		check_admin_referer( 'theme_check2_export' );

		$report    = $this->build_report();
		$severity  = $this->get_selected_severity();
		$category  = $this->get_selected_category();
		$exporter  = new Json_Exporter();
		$payload   = $exporter->export( $report, $severity, $category );
		$theme_slug = (string) $report->get_context()->get( 'theme_slug', 'theme' );

		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="theme-check2-' . sanitize_file_name( $theme_slug ) . '.json"' );

		echo $exporter->encode( $payload ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		exit;
	}

	/**
	 * Renders the admin page.
	 *
	 * @return void
	 */
	public function render(): void {
		$selected_theme    = $this->get_selected_theme();
		$selected_severity = $this->get_selected_severity();
		$selected_category = $this->get_selected_category();
		$is_scan_requested = isset( $_GET['theme'] );
		
		if ( $is_scan_requested ) {
			wp_clean_themes_cache();
			$report            = $this->build_report();
			$theme             = $report->get_context()->get( 'theme' );
			$summary           = $report->get_summary();
			$file_counts       = $this->get_file_counts( $report->get_context()->get( 'files', array() ) );
			$results           = $report->get_filtered_results( $selected_severity, $selected_category );
			$filtered_summary  = $report->summarize_results( $results );
			$runtime           = $report->get_context()->get( 'runtime', array() );
			$runtime_status    = isset( $runtime['status'] ) ? (string) $runtime['status'] : 'unknown';
			$runtime_message   = isset( $runtime['message'] ) ? (string) $runtime['message'] : '';
			$runtime_summary   = isset( $runtime['summary'] ) && is_array( $runtime['summary'] ) ? $runtime['summary'] : array(
				'scripts' => 0,
				'styles'  => 0,
			);
		} else {
			$theme = wp_get_theme( $selected_theme );
		}
		
		$export_url        = $this->get_export_url( $selected_theme, $selected_severity, $selected_category );
		?>
		<div class="wrap theme-check2-wrap">
			<h1><?php esc_html_e( 'Theme Check2', 'theme-check2' ); ?></h1>
			<p><?php esc_html_e( 'General, security, and runtime performance MVP checks are active. You can scan a theme, filter findings, export JSON, or run the same scan through WP-CLI.', 'theme-check2' ); ?></p>

			<div class="theme-check2-panel">
				<h2><?php esc_html_e( 'Run Scan', 'theme-check2' ); ?></h2>
				<form method="get" action="">
					<input type="hidden" name="page" value="theme-check2" />
					<label for="theme-check2-theme">
						<strong><?php esc_html_e( 'Theme', 'theme-check2' ); ?></strong>
					</label>
					<select id="theme-check2-theme" name="theme">
						<?php foreach ( wp_get_themes() as $stylesheet => $available_theme ) : ?>
							<option value="<?php echo esc_attr( $stylesheet ); ?>" <?php selected( $stylesheet, $theme->get_stylesheet() ); ?>>
								<?php echo esc_html( $available_theme->get( 'Name' ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label for="theme-check2-severity">
						<strong><?php esc_html_e( 'Severity', 'theme-check2' ); ?></strong>
					</label>
					<select id="theme-check2-severity" name="severity">
						<option value=""><?php esc_html_e( 'All severities', 'theme-check2' ); ?></option>
						<?php foreach ( Check_Severity::all() as $severity ) : ?>
							<option value="<?php echo esc_attr( $severity ); ?>" <?php selected( $severity, $selected_severity ); ?>>
								<?php echo esc_html( ucfirst( $severity ) ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<label for="theme-check2-category">
						<strong><?php esc_html_e( 'Category', 'theme-check2' ); ?></strong>
					</label>
					<select id="theme-check2-category" name="category">
						<option value=""><?php esc_html_e( 'All categories', 'theme-check2' ); ?></option>
						<?php foreach ( Check_Categories::get_categories() as $slug => $label ) : ?>
							<option value="<?php echo esc_attr( $slug ); ?>" <?php selected( $slug, $selected_category ); ?>>
								<?php echo esc_html( $label ); ?>
							</option>
						<?php endforeach; ?>
					</select>

					<?php submit_button( __( 'Scan Theme', 'theme-check2' ), 'primary', '', false ); ?>
					<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export JSON', 'theme-check2' ); ?></a>
				</form>
			</div>

			<?php if ( $is_scan_requested ) : ?>
			<div class="theme-check2-grid">
				<div class="theme-check2-panel">
					<h2><?php esc_html_e( 'Theme Context', 'theme-check2' ); ?></h2>
					<ul>
						<li><strong><?php esc_html_e( 'Theme:', 'theme-check2' ); ?></strong> <?php echo esc_html( $theme->get( 'Name' ) ); ?></li>
						<li><strong><?php esc_html_e( 'Stylesheet:', 'theme-check2' ); ?></strong> <?php echo esc_html( $theme->get_stylesheet() ); ?></li>
						<li><strong><?php esc_html_e( 'Path:', 'theme-check2' ); ?></strong> <?php echo esc_html( $theme->get_stylesheet_directory() ); ?></li>
					</ul>
				</div>

				<div class="theme-check2-panel">
					<h2><?php esc_html_e( 'Scan Summary', 'theme-check2' ); ?></h2>
					<ul>
						<li><strong><?php esc_html_e( 'Registered Checks:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $summary['registered_checks'] ); ?></li>
						<li><strong><?php esc_html_e( 'Total Results:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $summary['total_results'] ); ?></li>
						<li><strong><?php esc_html_e( 'Visible Results:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $filtered_summary['total_results'] ); ?></li>
						<li><strong><?php esc_html_e( 'Errors:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $filtered_summary['error'] ); ?></li>
						<li><strong><?php esc_html_e( 'Warnings:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $filtered_summary['warning'] ); ?></li>
						<li><strong><?php esc_html_e( 'Info:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $filtered_summary['info'] ); ?></li>
					</ul>
				</div>

				<div class="theme-check2-panel">
					<h2><?php esc_html_e( 'Collected Files', 'theme-check2' ); ?></h2>
					<ul>
						<li><strong><?php esc_html_e( 'PHP:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['php'] ); ?></li>
						<li><strong><?php esc_html_e( 'CSS:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['css'] ); ?></li>
						<li><strong><?php esc_html_e( 'JS:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['js'] ); ?></li>
						<li><strong><?php esc_html_e( 'JSON:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['json'] ); ?></li>
						<li><strong><?php esc_html_e( 'Block Templates:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['block'] ); ?></li>
						<li><strong><?php esc_html_e( 'Other:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) $file_counts['other'] ); ?></li>
						<li><strong><?php esc_html_e( 'Total:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) array_sum( $file_counts ) ); ?></li>
					</ul>
				</div>

				<div class="theme-check2-panel">
					<h2><?php esc_html_e( 'Runtime Probe', 'theme-check2' ); ?></h2>
					<ul>
						<li><strong><?php esc_html_e( 'Status:', 'theme-check2' ); ?></strong> <span class="theme-check2-badge theme-check2-badge-<?php echo esc_attr( $this->map_runtime_status_to_badge( $runtime_status ) ); ?>"><?php echo esc_html( $runtime_status ); ?></span></li>
						<li><strong><?php esc_html_e( 'Scripts Captured:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) ( $runtime_summary['scripts'] ?? 0 ) ); ?></li>
						<li><strong><?php esc_html_e( 'Styles Captured:', 'theme-check2' ); ?></strong> <?php echo esc_html( (string) ( $runtime_summary['styles'] ?? 0 ) ); ?></li>
					</ul>
					<?php if ( '' !== $runtime_message ) : ?>
						<p><?php echo esc_html( $runtime_message ); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="theme-check2-panel">
				<h2><?php esc_html_e( 'Results', 'theme-check2' ); ?></h2>
				<?php if ( ! $results ) : ?>
					<p><?php esc_html_e( 'No findings match the current filters.', 'theme-check2' ); ?></p>
				<?php else : ?>
					<table class="widefat striped">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Severity', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'Category', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'Check', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'Message', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'File', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'Line', 'theme-check2' ); ?></th>
								<th><?php esc_html_e( 'Confidence', 'theme-check2' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $results as $result ) : ?>
								<tr>
									<td><span class="theme-check2-badge theme-check2-badge-<?php echo esc_attr( (string) $result->get( 'severity' ) ); ?>"><?php echo esc_html( (string) $result->get( 'severity' ) ); ?></span></td>
									<td><?php echo esc_html( (string) $result->get( 'category' ) ); ?></td>
									<td><?php echo esc_html( (string) $result->get( 'label' ) ); ?></td>
									<td><?php echo esc_html( (string) $result->get( 'message' ) ); ?></td>
									<td><?php echo esc_html( (string) $result->get( 'file' ) ); ?></td>
									<td><?php echo esc_html( (string) $result->get( 'line' ) ); ?></td>
									<td><?php echo esc_html( (string) $result->get( 'confidence' ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Builds a report from current filters.
	 *
	 * @return \Theme_Check2\Checker\Report\Report
	 */
	private function build_report() {
		return $this->runner->run(
			new Check_Context(
				array(
					'theme_slug' => $this->get_selected_theme(),
				)
			)
		);
	}

	/**
	 * Returns the selected theme slug.
	 *
	 * @return string
	 */
	private function get_selected_theme(): string {
		$theme = isset( $_GET['theme'] ) ? sanitize_text_field( wp_unslash( $_GET['theme'] ) ) : '';

		if ( '' !== $theme ) {
			return $theme;
		}

		return wp_get_theme()->get_stylesheet();
	}

	/**
	 * Returns the selected severity filter.
	 *
	 * @return string
	 */
	private function get_selected_severity(): string {
		$severity = isset( $_GET['severity'] ) ? sanitize_text_field( wp_unslash( $_GET['severity'] ) ) : '';

		return in_array( $severity, Check_Severity::all(), true ) ? $severity : '';
	}

	/**
	 * Returns the selected category filter.
	 *
	 * @return string
	 */
	private function get_selected_category(): string {
		$category = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';

		return in_array( $category, Check_Categories::get_category_slugs(), true ) ? $category : '';
	}

	/**
	 * Builds the export URL for the current filter state.
	 *
	 * @param string $theme Theme slug.
	 * @param string $severity Severity filter.
	 * @param string $category Category filter.
	 * @return string
	 */
	private function get_export_url( string $theme, string $severity, string $category ): string {
		$query_args = array(
			'page'                => 'theme-check2',
			'theme'               => $theme,
			'severity'            => $severity,
			'category'            => $category,
			'theme_check2_export' => 'json',
		);

		return wp_nonce_url( add_query_arg( $query_args, admin_url( 'tools.php' ) ), 'theme_check2_export' );
	}

	/**
	 * Counts collected files by group.
	 *
	 * @param array<string, array<string, string>> $files Collected files.
	 * @return array<string, int>
	 */
	private function get_file_counts( array $files ): array {
		$counts = array(
			'php'   => 0,
			'css'   => 0,
			'js'    => 0,
			'json'  => 0,
			'block' => 0,
			'other' => 0,
		);

		foreach ( $counts as $group => $count ) {
			$counts[ $group ] = isset( $files[ $group ] ) ? count( $files[ $group ] ) : 0;
		}

		return $counts;
	}

	/**
	 * Maps runtime status values to existing badge styles.
	 *
	 * @param string $status Runtime status.
	 * @return string
	 */
	private function map_runtime_status_to_badge( string $status ): string {
		switch ( $status ) {
			case 'completed':
				return 'info';
			case 'error':
				return 'error';
			case 'skipped':
			default:
				return 'warning';
		}
	}
}
