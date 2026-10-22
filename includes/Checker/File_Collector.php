<?php
/**
 * Theme file collector.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

use WP_Theme;

class File_Collector {
	/**
	 * Collects theme files grouped by broad type.
	 *
	 * @param WP_Theme $theme Theme to scan.
	 * @return array<string, array<string, string>>
	 */
	public function collect( WP_Theme $theme ): array {
		$groups = array(
			'php'   => array(),
			'css'   => array(),
			'js'    => array(),
			'json'  => array(),
			'block' => array(),
			'other' => array(),
		);

		$files = $theme->get_files(
			null,
			-1,
			true
		);

		unset( $files[0] );

		foreach ( $files as $relative_path => $absolute_path ) {
			if ( ! is_string( $relative_path ) || ! is_string( $absolute_path ) ) {
				continue;
			}

			if ( $this->is_excluded( $relative_path ) ) {
				continue;
			}

			$group = $this->detect_group( $relative_path );

			$groups[ $group ][ $relative_path ] = $absolute_path;
		}

		return $groups;
	}

	/**
	 * Determines whether a file path belongs to an excluded directory.
	 *
	 * @param string $relative_path Relative file path in the theme.
	 * @return bool
	 */
	private function is_excluded( string $relative_path ): bool {
		$normalized = str_replace( '\\', '/', $relative_path );

		$excluded_patterns = array(
			'node_modules/',
			'vendor/',
			'.git/',
			'.github/',
			'tests/',
			'dist/',
			'build/',
			'.svn/',
		);

		/**
		 * Filters the directory patterns to exclude from scanning.
		 *
		 * @param string[] $excluded_patterns List of prefix patterns to exclude.
		 * @param string   $relative_path    Relative path of the current file.
		 */
		$excluded_patterns = (array) apply_filters( 'theme_check2_excluded_directories', $excluded_patterns, $relative_path );

		foreach ( $excluded_patterns as $pattern ) {
			if ( '' !== $pattern && 0 === strpos( $normalized, $pattern ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Detects the file group for one file.
	 *
	 * @param string $relative_path Relative file path in the theme.
	 * @return string
	 */
	private function detect_group( string $relative_path ): string {
		$extension = strtolower( pathinfo( $relative_path, PATHINFO_EXTENSION ) );

		switch ( $extension ) {
			case 'php':
				return 'php';
			case 'css':
				return 'css';
			case 'js':
				return 'js';
			case 'json':
				return 'json';
		}

		if ( 0 === strpos( $relative_path, 'templates/' ) || 0 === strpos( $relative_path, 'parts/' ) ) {
			return 'block';
		}

		return 'other';
	}
}
