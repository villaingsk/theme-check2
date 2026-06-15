<?php
/**
 * Checks for .screen-reader-text CSS support.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\Accessibility;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Screen_Reader_Text_Check extends Abstract_Check {
	public function get_slug(): string {
		return 'screen_reader_text';
	}

	public function get_label(): string {
		return __( 'Screen Reader Text Class', 'theme-check2' );
	}

	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_ACCESSIBILITY );
	}

	public function run( Check_Context $context ): array {
		foreach ( $this->get_files_by_group( $context, 'css' ) as $relative_path => $absolute_path ) {
			$content = $this->read_file( $context, $relative_path );

			if ( '' !== $content && preg_match( '/\.screen-reader-text\b/i', $content ) ) {
				return array();
			}
		}

		return array(
			$this->create_result(
				array(
					'severity'   => Check_Severity::INFO,
					'category'   => Check_Categories::CATEGORY_ACCESSIBILITY,
					'message'    => __( 'No .screen-reader-text CSS selector was found. WordPress-generated accessibility helper text should be styled by the theme.', 'theme-check2' ),
					'file'       => 'style.css',
					'confidence' => 'high',
				)
			),
		);
	}
}
