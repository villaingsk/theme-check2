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
		$severity  = $this->get_selected_severities();
		$category  = $this->get_selected_categories();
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
		$selected_theme      = $this->get_selected_theme();
		$selected_severities = $this->get_selected_severities();
		$selected_categories = $this->get_selected_categories();
		$is_scan_requested   = isset( $_GET['theme'] );
		
		if ( $is_scan_requested ) {
			wp_clean_themes_cache();
			$report            = $this->build_report();
			$theme             = $report->get_context()->get( 'theme' );
			$summary           = $report->get_summary();
			$file_counts       = $this->get_file_counts( $report->get_context()->get( 'files', array() ) );
			$results           = $report->get_filtered_results( $selected_severities, $selected_categories );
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
		
		$export_url = $this->get_export_url( $selected_theme, $selected_severities, $selected_categories );
		?>
		<div class="wrap theme-check2-wrap">
			<h1><?php esc_html_e( 'Theme Check2', 'theme-check2' ); ?></h1>
			<p><?php esc_html_e( 'General, security, and runtime performance MVP checks are active. You can scan a theme, filter findings, export JSON, or run the same scan through WP-CLI.', 'theme-check2' ); ?></p>

			<div class="theme-check2-panel">
				<h2><?php esc_html_e( 'Run Scan', 'theme-check2' ); ?></h2>
				<form method="get" action="" class="theme-check2-form">
					<input type="hidden" name="page" value="theme-check2" />

					<div class="theme-check2-filter-row">
						<label for="theme-check2-theme" class="theme-check2-filter-label">
							<strong><?php esc_html_e( 'Theme', 'theme-check2' ); ?>:</strong>
						</label>
						<select id="theme-check2-theme" name="theme">
							<?php foreach ( wp_get_themes() as $stylesheet => $available_theme ) : ?>
								<option value="<?php echo esc_attr( $stylesheet ); ?>" <?php selected( $stylesheet, $theme->get_stylesheet() ); ?>>
									<?php echo esc_html( $available_theme->get( 'Name' ) ); ?>
								</option>
							<?php endforeach; ?>
						</select>
					</div>

					<div class="theme-check2-filter-row">
						<span class="theme-check2-filter-label">
							<strong><?php esc_html_e( 'Severity', 'theme-check2' ); ?>:</strong>
						</span>
						<div class="theme-check2-checkbox-group">
							<?php foreach ( Check_Severity::all() as $severity ) : ?>
								<label class="theme-check2-checkbox-item">
									<input type="checkbox" name="severity[]" value="<?php echo esc_attr( $severity ); ?>" <?php checked( in_array( $severity, $selected_severities, true ) ); ?> />
									<span class="theme-check2-badge theme-check2-badge-<?php echo esc_attr( $severity ); ?>"><?php echo esc_html( ucfirst( $severity ) ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<span class="theme-check2-toggle-links">
							<button type="button" class="button-link theme-check2-check-all" data-target="severity[]"><?php esc_html_e( 'Pilih Semua', 'theme-check2' ); ?></button>
							<span class="sep">|</span>
							<button type="button" class="button-link theme-check2-uncheck-all" data-target="severity[]"><?php esc_html_e( 'Kosongkan', 'theme-check2' ); ?></button>
						</span>
					</div>

					<div class="theme-check2-filter-row">
						<span class="theme-check2-filter-label">
							<strong><?php esc_html_e( 'Category', 'theme-check2' ); ?>:</strong>
						</span>
						<div class="theme-check2-checkbox-group">
							<?php foreach ( Check_Categories::get_categories() as $slug => $label ) : ?>
								<label class="theme-check2-checkbox-item">
									<input type="checkbox" name="category[]" value="<?php echo esc_attr( $slug ); ?>" <?php checked( in_array( $slug, $selected_categories, true ) ); ?> />
									<span><?php echo esc_html( $label ); ?></span>
								</label>
							<?php endforeach; ?>
						</div>
						<span class="theme-check2-toggle-links">
							<button type="button" class="button-link theme-check2-check-all" data-target="category[]"><?php esc_html_e( 'Pilih Semua', 'theme-check2' ); ?></button>
							<span class="sep">|</span>
							<button type="button" class="button-link theme-check2-uncheck-all" data-target="category[]"><?php esc_html_e( 'Kosongkan', 'theme-check2' ); ?></button>
						</span>
					</div>

					<div class="theme-check2-actions">
						<?php submit_button( __( 'Scan Theme', 'theme-check2' ), 'primary', '', false ); ?>
						<button type="submit" name="rescan" value="1" class="button"><?php esc_html_e( 'Scan Ulang (Bust Cache)', 'theme-check2' ); ?></button>
						<a class="button" href="<?php echo esc_url( $export_url ); ?>"><?php esc_html_e( 'Export JSON', 'theme-check2' ); ?></a>
					</div>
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
				<div class="theme-check2-results-header">
					<h2><?php esc_html_e( 'Results', 'theme-check2' ); ?></h2>
					<div class="theme-check2-results-tools">
						<input type="search" id="theme-check2-search" placeholder="<?php esc_attr_e( 'Cari temuan (pesan, file, check)...', 'theme-check2' ); ?>" class="regular-text" />
						<span id="theme-check2-counter" class="theme-check2-counter">
							<?php
							/* translators: 1: Visible count, 2: Total count. */
							printf( esc_html__( 'Menampilkan %1$d dari %2$d temuan', 'theme-check2' ), count( $results ), count( $results ) );
							?>
						</span>
					</div>
				</div>
				<?php if ( ! $results ) : ?>
					<p id="theme-check2-no-results"><?php esc_html_e( 'No findings match the current filters.', 'theme-check2' ); ?></p>
				<?php else : ?>
					<p id="theme-check2-no-results" style="display: none;"><?php esc_html_e( 'No findings match the current search or filters.', 'theme-check2' ); ?></p>
					<div class="theme-check2-table-wrapper">
						<table class="widefat striped theme-check2-table" id="theme-check2-findings-table">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Severity', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Category', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Check', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Message', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'File', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Line', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Confidence', 'theme-check2' ); ?></th>
									<th><?php esc_html_e( 'Aksi', 'theme-check2' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ( $results as $index => $result ) : 
									$line_num = (int) $result->get( 'line' );
									$file_rel = (string) $result->get( 'file' );
									$snippet  = $this->get_code_snippet( $theme, $file_rel, $line_num );
								?>
									<tr class="theme-check2-row" data-severity="<?php echo esc_attr( (string) $result->get( 'severity' ) ); ?>" data-category="<?php echo esc_attr( (string) $result->get( 'category' ) ); ?>">
										<td><span class="theme-check2-badge theme-check2-badge-<?php echo esc_attr( (string) $result->get( 'severity' ) ); ?>"><?php echo esc_html( (string) $result->get( 'severity' ) ); ?></span></td>
										<td><?php echo esc_html( (string) $result->get( 'category' ) ); ?></td>
										<td><?php echo esc_html( (string) $result->get( 'label' ) ); ?></td>
										<td><?php echo esc_html( (string) $result->get( 'message' ) ); ?></td>
										<td><?php echo '' !== $file_rel ? '<code title="' . esc_attr( $file_rel ) . '">' . esc_html( $file_rel ) . '</code>' : '-'; ?></td>
										<td><?php echo $line_num > 0 ? esc_html( (string) $line_num ) : '-'; ?></td>
										<td><?php echo esc_html( (string) $result->get( 'confidence' ) ); ?></td>
										<td>
											<?php if ( null !== $snippet ) : ?>
												<button type="button" class="button button-small theme-check2-snippet-toggle" data-target="snippet-<?php echo esc_attr( (string) $index ); ?>">
													<?php esc_html_e( 'Lihat Kode', 'theme-check2' ); ?>
												</button>
											<?php else : ?>
												-
											<?php endif; ?>
										</td>
									</tr>
									<?php if ( null !== $snippet ) : ?>
										<tr class="theme-check2-snippet-row" id="snippet-<?php echo esc_attr( (string) $index ); ?>" style="display: none;" data-parent-severity="<?php echo esc_attr( (string) $result->get( 'severity' ) ); ?>" data-parent-category="<?php echo esc_attr( (string) $result->get( 'category' ) ); ?>">
											<td colspan="8">
												<pre class="theme-check2-code-snippet"><code><?php echo esc_html( $snippet ); ?></code></pre>
											</td>
										</tr>
									<?php endif; ?>
								<?php endforeach; ?>
							</tbody>
						</table>
					</div>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Builds a report from current filters with transient caching.
	 *
	 * @return \Theme_Check2\Checker\Report\Report
	 */
	private function build_report() {
		$theme_slug = $this->get_selected_theme();
		$theme      = wp_get_theme( $theme_slug );
		$cache_key  = 'tc2_rep_' . substr( md5( $theme_slug . '_' . $theme->get_stylesheet_directory() ), 0, 20 );

		$force_rescan = isset( $_GET['rescan'] ) && '1' === $_GET['rescan'];

		if ( ! $force_rescan ) {
			$cached = get_transient( $cache_key );
			if ( $cached instanceof \Theme_Check2\Checker\Report\Report ) {
				return $cached;
			}
		}

		$report = $this->runner->run(
			new Check_Context(
				array(
					'theme_slug' => $theme_slug,
				)
			)
		);

		// Cache for 10 minutes.
		set_transient( $cache_key, $report, 10 * MINUTE_IN_SECONDS );

		return $report;
	}

	/**
	 * Extracts a snippet around a reported line number.
	 *
	 * @param \WP_Theme|null $theme Target theme.
	 * @param string         $relative_path Relative file path.
	 * @param int            $line Target line number.
	 * @return string|null
	 */
	private function get_code_snippet( $theme, string $relative_path, int $line ): ?string {
		if ( ! ( $theme instanceof \WP_Theme ) || $line <= 0 || '' === $relative_path ) {
			return null;
		}

		$file_path = $theme->get_stylesheet_directory() . '/' . ltrim( $relative_path, '/\\' );
		if ( ! file_exists( $file_path ) || ! is_readable( $file_path ) || filesize( $file_path ) > 500000 ) {
			return null;
		}

		$file_lines = @file( $file_path );
		if ( ! is_array( $file_lines ) ) {
			return null;
		}

		$start  = max( 0, $line - 3 );
		$end    = min( count( $file_lines ), $line + 2 );
		$output = '';

		for ( $i = $start; $i < $end; $i++ ) {
			$line_num = $i + 1;
			$prefix   = ( $line_num === $line ) ? ' > ' : '   ';
			$output  .= sprintf( "%4d%s%s", $line_num, $prefix, rtrim( $file_lines[ $i ] ) ) . "\n";
		}

		return $output;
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
	 * Returns the selected severities filter.
	 *
	 * @return string[]
	 */
	private function get_selected_severities(): array {
		if ( ! isset( $_GET['theme'] ) && ! isset( $_GET['severity'] ) ) {
			return Check_Severity::all();
		}

		if ( ! isset( $_GET['severity'] ) ) {
			return array();
		}

		$raw      = (array) wp_unslash( $_GET['severity'] );
		$all      = Check_Severity::all();
		$selected = array();

		foreach ( $raw as $item ) {
			$item = sanitize_text_field( (string) $item );
			if ( in_array( $item, $all, true ) ) {
				$selected[] = $item;
			}
		}

		return array_values( array_unique( $selected ) );
	}

	/**
	 * Returns the selected categories filter.
	 *
	 * @return string[]
	 */
	private function get_selected_categories(): array {
		if ( ! isset( $_GET['theme'] ) && ! isset( $_GET['category'] ) ) {
			return Check_Categories::get_category_slugs();
		}

		if ( ! isset( $_GET['category'] ) ) {
			return array();
		}

		$raw      = (array) wp_unslash( $_GET['category'] );
		$all      = Check_Categories::get_category_slugs();
		$selected = array();

		foreach ( $raw as $item ) {
			$item = sanitize_text_field( (string) $item );
			if ( in_array( $item, $all, true ) ) {
				$selected[] = $item;
			}
		}

		return array_values( array_unique( $selected ) );
	}

	/**
	 * Returns the selected severity filter (first selected or empty).
	 *
	 * @return string
	 */
	private function get_selected_severity(): string {
		$severities = $this->get_selected_severities();

		return ! empty( $severities ) ? reset( $severities ) : '';
	}

	/**
	 * Returns the selected category filter (first selected or empty).
	 *
	 * @return string
	 */
	private function get_selected_category(): string {
		$categories = $this->get_selected_categories();

		return ! empty( $categories ) ? reset( $categories ) : '';
	}

	/**
	 * Builds the export URL for the current filter state.
	 *
	 * @param string   $theme Theme slug.
	 * @param string[] $severities Severities filter.
	 * @param string[] $categories Categories filter.
	 * @return string
	 */
	private function get_export_url( string $theme, array $severities, array $categories ): string {
		$query_args = array(
			'page'                => 'theme-check2',
			'theme'               => $theme,
			'theme_check2_export' => 'json',
		);

		if ( ! empty( $severities ) ) {
			$query_args['severity'] = $severities;
		}

		if ( ! empty( $categories ) ) {
			$query_args['category'] = $categories;
		}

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
