<?php
/**
 * Validates theme.json syntax.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Severity;

class Theme_Json_Validity_Check extends Abstract_Check {
	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return 'theme_json_validity';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Theme JSON Validity', 'theme-check2' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_categories(): array {
		return array( Check_Categories::CATEGORY_GENERAL );
	}

	/**
	 * {@inheritDoc}
	 */
	public function run( Check_Context $context ): array {
		$theme_json_path = $this->get_file_path( $context, 'theme.json' );

		if ( '' === $theme_json_path ) {
			return array();
		}

		$content = $this->read_file( $context, 'theme.json' );

		if ( '' === $content ) {
			return array(
				$this->create_result(
					array(
						'severity' => Check_Severity::WARNING,
						'category' => Check_Categories::CATEGORY_GENERAL,
						'message'  => __( 'theme.json exists but could not be read.', 'theme-check2' ),
						'file'     => 'theme.json',
					)
				),
			);
		}

		json_decode( $content, true );

		if ( JSON_ERROR_NONE === json_last_error() ) {
			return array();
		}

		return array(
			$this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => sprintf(
						/* translators: %s: JSON error message. */
						__( 'theme.json contains invalid JSON: %s', 'theme-check2' ),
						json_last_error_msg()
					),
					'file'     => 'theme.json',
				)
			),
		);
	}
}
