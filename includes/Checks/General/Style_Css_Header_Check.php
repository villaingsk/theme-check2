<?php
/**
 * Verifies required style.css header fields.
 *
 * @package Theme_Check2
 */

namespace Theme_Check2\Checks\General;

use Theme_Check2\Checker\Abstract_Check;
use Theme_Check2\Checker\Check_Categories;
use Theme_Check2\Checker\Check_Context;
use Theme_Check2\Checker\Check_Result;
use Theme_Check2\Checker\Check_Severity;

class Style_Css_Header_Check extends Abstract_Check {
	/**
	 * {@inheritDoc}
	 */
	public function get_slug(): string {
		return 'style_css_header';
	}

	/**
	 * {@inheritDoc}
	 */
	public function get_label(): string {
		return __( 'Style.css Header', 'theme-check2' );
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
		$style_path = $this->get_file_path( $context, 'style.css' );

		if ( '' === $style_path ) {
			return array(
				$this->create_result(
					array(
						'severity' => Check_Severity::ERROR,
						'category' => Check_Categories::CATEGORY_GENERAL,
						'message'  => __( 'Missing required theme stylesheet file style.css.', 'theme-check2' ),
						'file'     => 'style.css',
					)
				),
			);
		}

		$headers = get_file_data(
			$style_path,
			array(
				'name'       => 'Theme Name',
				'textdomain' => 'Text Domain',
				'version'    => 'Version',
			)
		);

		$results = array();

		if ( empty( $headers['name'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::ERROR,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'style.css is missing the Theme Name header.', 'theme-check2' ),
					'file'     => 'style.css',
				)
			);
		}

		if ( empty( $headers['version'] ) ) {
			$results[] = $this->create_result(
				array(
					'severity' => Check_Severity::WARNING,
					'category' => Check_Categories::CATEGORY_GENERAL,
					'message'  => __( 'style.css is missing the Version header.', 'theme-check2' ),
					'file'     => 'style.css',
				)
			);
		}

		return $results;
	}
}
