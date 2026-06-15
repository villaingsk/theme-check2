<?php
/**
 * Base class for checks.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checker;

abstract class Abstract_Check implements Check_Interface {
	/**
	 * Returns the human-readable label.
	 *
	 * @return string
	 */
	public function get_label(): string {
		return $this->get_slug();
	}

	/**
	 * Creates a result object for this check.
	 *
	 * @param array<string, mixed> $data Result payload.
	 * @return Check_Result
	 */
	protected function create_result( array $data ): Check_Result {
		return new Check_Result(
			array_merge(
				array(
					'check' => $this->get_slug(),
					'label' => $this->get_label(),
				),
				$data
			)
		);
	}

	/**
	 * Returns collected files for one group.
	 *
	 * @param Check_Context $context Check context.
	 * @param string        $group File group.
	 * @return array<string, string>
	 */
	protected function get_files_by_group( Check_Context $context, string $group ): array {
		$files = $context->get( 'files', array() );

		if ( ! is_array( $files ) || ! isset( $files[ $group ] ) || ! is_array( $files[ $group ] ) ) {
			return array();
		}

		return $files[ $group ];
	}

	/**
	 * Returns one collected file path by relative path.
	 *
	 * @param Check_Context $context Check context.
	 * @param string        $relative_path Relative path.
	 * @return string
	 */
	protected function get_file_path( Check_Context $context, string $relative_path ): string {
		$files = $context->get( 'files', array() );

		if ( ! is_array( $files ) ) {
			return '';
		}

		foreach ( $files as $group_files ) {
			if ( is_array( $group_files ) && isset( $group_files[ $relative_path ] ) && is_string( $group_files[ $relative_path ] ) ) {
				return $group_files[ $relative_path ];
			}
		}

		return '';
	}

	/**
	 * Reads one collected file.
	 *
	 * @param Check_Context $context Check context.
	 * @param string        $relative_path Relative path.
	 * @return string
	 */
	protected function read_file( Check_Context $context, string $relative_path ): string {
		$path = $this->get_file_path( $context, $relative_path );

		if ( '' === $path || ! is_readable( $path ) ) {
			return '';
		}

		$content = file_get_contents( $path );

		return is_string( $content ) ? $content : '';
	}

	/**
	 * Reads file lines for heuristic checks.
	 *
	 * @param Check_Context $context Check context.
	 * @param string        $relative_path Relative path.
	 * @return string[]
	 */
	protected function read_file_lines( Check_Context $context, string $relative_path ): array {
		$path = $this->get_file_path( $context, $relative_path );

		if ( '' === $path || ! is_readable( $path ) ) {
			return array();
		}

		$lines = file( $path, FILE_IGNORE_NEW_LINES );

		return is_array( $lines ) ? $lines : array();
	}

	/**
	 * Returns runtime probe data.
	 *
	 * @param Check_Context $context Check context.
	 * @return array<string, mixed>
	 */
	protected function get_runtime( Check_Context $context ): array {
		$runtime = $context->get( 'runtime', array() );

		return is_array( $runtime ) ? $runtime : array();
	}
}
