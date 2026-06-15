<?php
/**
 * Check runner.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

use Theme_Check2\Checker\Report\Report;
use Theme_Check2\Runtime\Asset_Collector;

class Runner {
	/**
	 * Check repository.
	 *
	 * @var Check_Repository_Interface
	 */
	private $repository;

	/**
	 * Theme file collector.
	 *
	 * @var File_Collector
	 */
	private $file_collector;

	/**
	 * Runtime asset collector.
	 *
	 * @var Asset_Collector
	 */
	private $asset_collector;

	/**
	 * Constructor.
	 *
	 * @param Check_Repository_Interface $repository Check repository.
	 */
	public function __construct( Check_Repository_Interface $repository ) {
		$this->repository      = $repository;
		$this->file_collector  = new File_Collector();
		$this->asset_collector = new Asset_Collector();
	}

	/**
	 * Runs all registered checks.
	 *
	 * @param Check_Context $context Execution context.
	 * @return Report
	 */
	public function run( Check_Context $context ): Report {
		$theme = $this->resolve_theme( $context );

		$context = $context
			->with( 'theme', $theme )
			->with( 'theme_slug', $theme->get_stylesheet() )
			->with( 'theme_name', $theme->get( 'Name' ) )
			->with( 'theme_path', $theme->get_stylesheet_directory() )
			->with( 'files', $this->file_collector->collect( $theme ) )
			->with( 'runtime', $this->asset_collector->collect( $theme ) );

		$results = array();
		$checks  = $this->repository->get_checks();

		foreach ( $checks as $check ) {
			foreach ( $check->run( $context ) as $result ) {
				if ( $result instanceof Check_Result ) {
					$results[] = $result;
				}
			}
		}

		return new Report( $context, $checks, $results );
	}

	/**
	 * Resolves the target theme from context.
	 *
	 * @param Check_Context $context Execution context.
	 * @return \WP_Theme
	 */
	private function resolve_theme( Check_Context $context ): \WP_Theme {
		$theme_slug = $context->get( 'theme_slug' );

		if ( is_string( $theme_slug ) && '' !== $theme_slug ) {
			return wp_get_theme( $theme_slug );
		}

		return wp_get_theme();
	}
}
