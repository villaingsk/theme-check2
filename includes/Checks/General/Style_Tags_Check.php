<?php
/**
 * Checks style.css tags that still matter for modern audits.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Style_Tags_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'style_tags';
	}

	public function get_label(): string {
		return __( 'Style.css Tags', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL, Check_Categories::CATEGORY_ACCESSIBILITY );
	}

	public function run( Check_Context $context ): array {
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array();
		}

		$headers = get_file_data(
			$style_path,
			array(
				'tags' => 'Tags',
			)
		);

		$tags_header = isset( $headers['tags'] ) ? (string) $headers['tags'] : '';
		$results     = array();

		if ( '' === trim( $tags_header ) ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_GENERAL,
					'message'    => __( 'style.css Tags header is empty or missing.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			);

			return $results;
		}

		$tags = array_filter( array_map( 'trim', explode( ',', $tags_header ) ) );
		$tags = array_map( 'strtolower', $tags );

		if ( in_array( 'accessibility-ready', $tags, true ) ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_ACCESSIBILITY,
					'message'    => __( 'The accessibility-ready tag is present. This usually implies the theme should meet a higher accessibility review bar.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			);
		}

		if ( in_array( 'full-site-editing', $tags, true ) && ! $this->looks_like_block_theme( $context ) ) {
			$results[] = $this->create_result(
				array(
					'severity'   => Check_Severity::WARNING,
					'category'   => Check_Categories::CATEGORY_GENERAL,
					'message'    => __( 'The full-site-editing tag is present, but required block theme files were not all detected.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'medium',
				)
			);
		}

		return $results;
	}

	/**
	 * Determines whether the scanned theme looks like a block theme.
	 *
	 * @param Check_Context $context Check context.
	 * @return bool
	 */
	private function looks_like_block_theme( Check_Context $context ): bool {
		$has_theme_json      = '' !== $this->get_file_path( $context, 'theme.json' );
		$has_html_index      = '' !== $this->get_file_path( $context, 'templates/index.html' );
		$has_legacy_html_dir = '' !== $this->get_file_path( $context, 'block-templates/index.html' );

		return $has_theme_json && ( $has_html_index || $has_legacy_html_dir );
	}
}
